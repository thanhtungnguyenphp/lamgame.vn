# Quy trình build và deploy thủ công

Dùng khi pipeline CI/CD không chạy được (hiện tại: CI/CD của lamgame chưa build thành công, tạm bỏ qua từ 02/12/2026). Quy trình này làm lại đúng những bước trong `.github/workflows/deploy.yml`, thêm sao lưu, kiểm tra và đường quay lại.

Thời gian: khoảng 5-10 phút. Gián đoạn: vài giây khi restart `lg-php`. Người thực hiện cần quyền SSH vào máy chủ và chạy được `docker`.

Mọi lệnh chạy trong thư mục `/data/www/lamgame.vn`. Lệnh PHP và Node luôn chạy **bên trong container** `lg-php` (host dùng PHP 8.2, container dùng PHP 8.3 và Node 20).

## 0. Cần biết trước khi làm

- Máy chủ chạy mã **từ thư mục làm việc** (`/data/www/lamgame.vn`), không phải từ một bản build riêng. Mọi thay đổi chưa commit trong thư mục này đang chạy thật. Build thủ công không xóa chúng, nhưng cũng không kiểm tra chúng.
- OPcache production đặt `validate_timestamps=0`: PHP **không tự nhận file đã đổi**. Bắt buộc `docker restart lg-php` (bước 7) sau khi đổi mã.
- Pipeline `deploy.yml` chỉ chạy `npm run build` (tạo `public/build`). Nó **không** build bundle theme `public/themes/shop/emsaigon/build` và `themes/admin/default/build`; hai thư mục đó được commit tay (xem mục 9).
- Route cache **đang bật** (từ T-006, 02/12/2026). Mọi thay đổi file route phải chạy lại `route:cache`, nếu không route mới không có hiệu lực.

## 1. Kiểm tra trước

```bash
git status -sb                       # nhánh, ahead/behind so với origin
git log -1 --format='%h %s'
git fetch origin main && git rev-list --count HEAD..origin/main   # số commit mới trên remote
df -h /                              # cần còn trống ít nhất vài GB
docker exec lg-php php artisan migrate:status | grep -c Pending   # số migration chờ
./scripts/smoke-check.sh             # lấy mốc: tất cả phải ĐẠT trước khi bắt đầu
```

Nếu smoke check đã có lỗi **trước** khi bạn làm gì, dừng lại và xử lý trước, đừng build chồng lên.

## 2. Sao lưu

```bash
TS=$(date +%Y%m%d-%H%M%S); B=/root/lamgame-backups/$TS; mkdir -p $B
tar czf $B/public-build.tar.gz public/build public/themes/shop/emsaigon/build \
        public/themes/admin/default/build public/themes/shop/default/build
./scripts/backup-db.sh               # bắt buộc nếu bước 5 sẽ chạy migration
git rev-parse HEAD > $B/HEAD.txt
```

## 3. Cập nhật mã

```bash
git pull --ff-only origin main
```

Nếu lệnh báo xung đột với thay đổi chưa commit trong thư mục làm việc, **dừng lại**. Không dùng `git reset --hard`, `git checkout .` hay `git stash` trên server production vì sẽ làm mất thay đổi đang chạy. Hỏi người giữ thay đổi đó.

## 4. Phụ thuộc và asset

```bash
# PHP: chỉ đổi khi composer.lock đổi; lệnh là no-op nếu không đổi, và luôn tạo lại autoload tối ưu
docker exec lg-php composer install --no-dev --optimize-autoloader --no-interaction

# Node: chỉ cần khi package-lock.json đổi. Kiểm tra trước:
docker exec lg-php sh -c 'cd /var/www/html && npm ls --depth=0 2>&1 | grep -E "missing|invalid|UNMET" || echo "node_modules đủ"'
# Nếu thiếu hoặc lệch, cài lại (bỏ tải Chromium của puppeteer vì chỉ dùng cho script chụp ảnh):
docker exec lg-php sh -c 'cd /var/www/html && PUPPETEER_SKIP_DOWNLOAD=1 npm ci'

# Build asset Vite (tạo public/build)
docker exec lg-php sh -c 'cd /var/www/html && PUPPETEER_SKIP_DOWNLOAD=1 npm run build'
```

Ghi chú:
- `npm run build` xóa rồi tạo lại `public/build`. Trang đang cache có thể còn tham chiếu tên file cũ cho tới khi được tạo lại (hiện không có trang nào của shop dùng `public/build`; nó phục vụ form và editor việc làm trong admin).
- `npm run prod` (= build + `sync:assets`) chỉ cần khi file CSS/JS ở `resources/themes/emsaigon/assets/` đã đổi. Trước khi chạy, so sánh hai thư mục để không ghi đè lùi file mới hơn trong `public/`.

## 5. Migration

```bash
docker exec lg-php php artisan migrate:status | grep Pending     # liệt kê
# Nếu có migration chờ: đã sao lưu DB ở bước 2, đọc kỹ từng file, rồi
docker exec lg-php php artisan migrate --force
```

Không chạy `migrate:fresh`, `migrate:refresh` hay `db:wipe` trên production.

## 6. Cache Laravel

```bash
docker exec lg-php php artisan config:cache
docker exec lg-php php artisan event:cache
docker exec lg-php php artisan view:clear && docker exec lg-php php artisan view:cache
docker exec lg-php php artisan route:cache     # bắt buộc khi file route đổi; nếu lỗi, chạy route:clear để site dùng route không cache
```

`cache:clear` thường không cần. Nếu cần xóa cache dữ liệu: lệnh chỉ xóa Redis DB 1 (cache và response cache, hiện khoảng 15.000 key). **Session và hàng đợi nằm ở DB 0 nên không mất.** Trang sẽ chậm hơn trong vài phút tới khi cache được tạo lại.

Sau khi sửa `.env`, luôn chạy lại `config:cache`, nếu không giá trị mới không có hiệu lực.

## 7. Nạp lại mã

```bash
docker exec lg-php php artisan queue:restart     # worker hoàn tất job hiện tại rồi tự khởi động lại
docker restart lg-php                            # xóa OPcache; nginx tự nhận IP mới (T-011), không cần reload nginx
```

Khi **`Dockerfile`** hoặc `docker-compose.yml` đổi (không phải mã ứng dụng), dùng quy trình dựng lại image ở `01-OPERATIONS-CHANGELOG.md`, mục 4.2.

## 8. Kiểm tra sau build

```bash
./scripts/smoke-check.sh                         # phải kết thúc bằng "KẾT QUẢ: ĐẠT"
docker exec lg-php php -r 'echo ini_get("opcache.validate_timestamps"), " ", PHP_VERSION, "\n";'   # 0 và 8.3.x
timeout 20 docker logs --since 10m lg-web 2>&1 | awk '$9>=500 && $9<600' | wc -l                    # số lỗi 5xx, mong đợi 0
tail -n 20 storage/logs/laravel-$(date +%F).log                                                      # lỗi mới sau thời điểm restart
tail -n 3 storage/logs/scheduler.log                                                                 # scheduler còn chạy
docker exec lg-php php artisan queue:monitor default                                                 # hàng đợi
```

Theo dõi Sentry khoảng 15 phút sau build. Nếu có lỗi mới, chuyển sang mục 10.

## 9. Những gì quy trình này không build

| Hạng mục | Lý do | Xử lý |
|---|---|---|
| `public/themes/shop/emsaigon/build` (bundle theme shop, gồm ứng dụng Vue của Bagisto Shop) | Không thuộc `deploy.yml`, được commit tay (lần cuối 03/04/2026). SCSS đã đổi ở commit `4dd1566` (22/05/2026, redesign UI) nhưng chưa được build vào bundle này. Build lại bằng cấu hình tối giản của repo gốc **không tái tạo được** bundle (thiếu phần Shop). | Cần cấu hình build của package Shop. Nếu thay bundle, giao diện các trang đăng ký, tìm kiếm, thanh toán sẽ đổi, nên phải kiểm tra bằng mắt trước. Theo dõi ở T-206. |
| `public/themes/admin/default/build` (admin) | Không thuộc `deploy.yml`, lần cuối 24/02/2026. | Chỉ build khi sửa `packages/Webkul/Admin/src/Resources/assets`. |
| Image Docker | Chỉ dựng lại khi `Dockerfile` đổi. | Mục 4.2 của `01-OPERATIONS-CHANGELOG.md`. |

## 10. Quay lại khi có sự cố

```bash
# Asset
tar xzf /root/lamgame-backups/<TS>/public-build.tar.gz -C /data/www/lamgame.vn

# Mã: quay về commit trước (an toàn hơn reset). Chỉ khi thư mục làm việc không có thay đổi chưa commit cần giữ
git log --oneline -5
git checkout <sha-cu> -- <file>      # khôi phục từng file, không đổi cả nhánh
docker exec lg-php php artisan config:cache && docker exec lg-php php artisan route:cache && docker restart lg-php

# Cơ sở dữ liệu: chỉ khi migration gây lỗi và đã sao lưu ở bước 2
zcat storage/app/db-backups/lamgame_<TS>.sql.gz | mysql lamgame    # xem RESTORE (T-007); thử trên DB tạm trước
```

Sau khi quay lại, chạy `./scripts/smoke-check.sh` và ghi nguyên nhân vào PR hoặc issue.

## 11. Tạm bỏ qua CI/CD

Mục tiêu: các lần push trong thời gian pipeline đang lỗi không chạy workflow hỏng và không tự deploy ngoài ý muốn.

- Thêm `[skip ci]` vào **dòng đầu hoặc thân** message commit: GitHub không chạy workflow `push` cho commit đó. `deploy.yml` chỉ chạy sau khi `CI - Test & Build` hoàn tất, nên cũng không chạy.
- Hoặc tắt workflow trên GitHub: Actions, chọn `CI - Test & Build` và `CD - Deploy to Production`, bấm "Disable workflow". Bật lại khi pipeline đã sửa (T-206).
- Khi tắt pipeline, **mọi thay đổi lên production phải đi qua quy trình này**, và nhớ ghi vào nhật ký (mục 12).

## 13. Cập nhật gói Composer (`composer update`)

Không chạy `composer update` trực tiếp trên `vendor/` của production. Làm theo cách của T-002 (chi tiết trong file task):

1. Sandbox: sao chép `composer.json`, `composer.lock`, `packages/` sang thư mục tạm, chạy `composer update <gói> --with-all-dependencies` trong container tạm `lamgamevn_php`. Composer 2.11 mặc định chặn phiên bản còn advisory; nếu phải chấp nhận (ví dụ Laravel 11), đặt `policy.advisories.block false` **chỉ trong sandbox**, rồi chạy `composer update --lock` với `composer.json` gốc để hash khớp.
2. Dựng bản app đầy đủ, `composer install --no-dev`, chạy các lệnh cache, so sánh phản hồi HTTP với origin production, thử các chức năng dùng gói vừa nâng.
3. Production: dựng `vendor.new`, `mv vendor vendor.old && mv vendor.new vendor`, restart `lg-php`, chạy `package:discover` và các lệnh cache ở mục 6, restart `lg-php lg-queue lg-scheduler`, chạy mục 8.

## 12. Nhật ký các lần build thủ công

| Ngày | Người làm | Commit | Việc đã làm | Kết quả |
|---|---|---|---|---|
| 02/12/2026 | Kiro (cùng chủ dự án) | `e791acf` | `composer install --no-dev -o` (không đổi gói); `npm run build` (Vite 5.4.20, 816 module, 2,9 giây) tạo lại `public/build`; `config:cache`, `event:cache`, `view:cache`; `queue:restart`; `docker restart lg-php`. Không có migration chờ. Không build bundle theme (mục 9). Sao lưu asset cũ. | `scripts/smoke-check.sh` ĐẠT (17 trang và API, 1 URL 404 đúng, 7 asset). Không có lỗi 5xx và không có lỗi mới trong log. |
| 02/12/2026 | Kiro (cùng chủ dự án) | image `lamgamevn_php` | Dựng lại image Docker (PHP 8.3.37, WebP, Node 20.20, Composer 2.11, extension `calendar`); recreate `lg-php`, `lg-queue`, `lg-scheduler`. | Extension giống hệt image cũ, `composer check-platform-reqs` đạt. Image cũ giữ tag `lamgamevn_php:backup-20261202`. |
| 02/12/2026 | Kiro (cùng chủ dự án) | `25b05c4` | Cập nhật bảo mật Composer (T-002): Laravel 11.46.0 lên 11.57.2 và 80 gói khác; hoán đổi `vendor`; `package:discover`, cache, restart `lg-php`, `lg-queue`, `lg-scheduler`. | Smoke check đạt, 27 URL giống trước nâng cấp, không có 5xx sau đổi. `vendor` cũ giữ ở `/root/lamgame-cleanup-2026-12-02/T-002/vendor.old`. |
