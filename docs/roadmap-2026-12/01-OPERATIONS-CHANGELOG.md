# Nhật ký thay đổi hạ tầng và runbook vận hành

Phạm vi: chỉ dự án lamgame.vn (thư mục `/data/www/lamgame.vn`, container `lg-*`). Máy chủ còn chạy các dự án khác; chúng không nằm trong tài liệu này.

Ngày thực hiện: 02/12/2026, trừ khi ghi khác. Các thay đổi đã nằm trong commit `b7585e9` (cấu hình, script) trừ mục 11 (xem trạng thái ở cuối mục).

## 1. Những gì đã thay đổi

| # | Hạng mục | Trước | Sau |
|---|---|---|---|
| 1 | HTTPS và non-www | Cấu hình rải rác, lỗi redirect | `docker/nginx/lamgame.conf`: `www` về non-www, `http` về `https` dựa vào `X-Forwarded-Proto` (Cloudflare Tunnel luôn gửi), `/index.php/...` và `*.html` về URL sạch. |
| 2 | CSS và file tĩnh trả 404 | Container nginx chạy cấu hình cũ trong bộ nhớ | Reload nginx; xem mục 3 (nguyên nhân gốc). |
| 3 | Cổng dịch vụ mở ra Internet | Redis (63794, không mật khẩu), Meilisearch (7703), Mailpit (49170, 8028), Soketi (6001) và web (49171) lắng nghe `0.0.0.0` | Tất cả bind `127.0.0.1` trong `docker-compose.yml`. Container vẫn nói chuyện với nhau qua mạng Docker. |
| 4 | OPcache | `validate_timestamps=1` (cấu hình dev) | `docker/php/zz-opcache.ini`: `validate_timestamps=0`, 256 MB, 30.000 file, JIT tắt, `enable_cli=0`. |
| 5 | php-fpm | `pm=ondemand`, 3 worker | `docker/php/zz-fpm-pool.conf`: `pm=dynamic`, `max_children=10`, `start=3`, spare 2-5, `max_requests=500`. |
| 6 | Cache Laravel | Không cache config, route, event | `config:cache`, `event:cache` đã bật; `route:cache` bật từ T-006 (02/12/2026). Sau khi sửa file route phải chạy lại `route:cache`. |
| 7 | nginx | Không nén, không cache trình duyệt | gzip; CSS/JS cache 1 giờ, ảnh và font cache 30 ngày. Cloudflare đang ghi đè TTL trình duyệt thành 4 giờ (đặt "Browser Cache TTL: Respect Existing Headers" nếu muốn dùng giá trị của origin). |
| 8 | Logrotate | Chưa cài trên host | `/etc/logrotate.d/lamgame` (từ `docker/logrotate/lamgame`): `laravel*.log` giữ 3 bản, các log còn lại giữ 7 bản, `copytruncate`. Đã sửa lỗi hai khối cùng khớp `laravel*.log`. |
| 9 | Backup DB | Chỉ có một file tay ngày 20/10 | `scripts/backup-db.sh` chạy cron 03:30 (`/etc/cron.d/lamgame-backup`), nén gzip, giữ 7 ngày tại `storage/app/db-backups` (thư mục quyền 700). |
| 10 | Dọn Docker hằng tuần | `docker-cleanup.sh` chạy `prune -a --volumes` và tìm log sai đường dẫn | `/usr/local/bin/docker-cleanup.sh` viết lại: không xóa volume, đọc đúng `DockerRootDir` (`/mnt/data/docker`), cắt log container lớn hơn 200 MB, xóa build cache cũ hơn 7 ngày. Cron chủ nhật 02:00. |
| 11 | Image Docker `lamgamevn_php` | Image dựng từ lâu, không có Dockerfile đầy đủ trong repo | Dựng lại `docker/php/Dockerfile` theo lịch sử build của image production; php, queue, scheduler dùng chung image. Chi tiết mục 4. |
| 12 | Dọn file rác | File `.backup` trong `app/`, `resources/`, `packages/`, thư mục `database/migrations.backup.*`, `scheduler.log` 15 MB, file `.sql` 95 MB trùng bản `.gz` | Chuyển file `.backup` sang `/root/lamgame-cleanup-2026-12-02/` (ngoài repo), `git rm` thư mục migrations backup, cắt `scheduler.log`, xóa `.sql` (giữ `.gz`). |
| 13 | nginx tự phân giải lại IP container (T-011) | `fastcgi_pass php:9000` và `proxy_pass http://lg-ohha-ai:8000/` phân giải một lần lúc khởi động | `resolver 127.0.0.11 valid=5s`, upstream dạng biến (`lg-php:9000`, `lg-ohha-ai:8000`). Recreate `php` không còn gây 502 (đo: 0 lỗi trên 135 request). |
| 14 | Build thủ công thay CI/CD (02/12/2026) | CI/CD của lamgame chưa build thành công | Quy trình ghi ở [runbooks/MANUAL-BUILD.md](runbooks/MANUAL-BUILD.md) và script `scripts/smoke-check.sh`. Lần build đầu: Vite `public/build`, cache Laravel, restart PHP; không build bundle theme (xem runbook mục 9). |

Trạng thái commit: các thay đổi 1-10 và 12 nằm trong `b7585e9` (đã push lên `main`). Mục 11 gồm hai phần: file `docker/php/Dockerfile` trong `b7585e9` là bản **chưa đầy đủ** (thiếu WebP, Node, `calendar`), và bản đầy đủ cùng dòng `image: lamgamevn_php` trong `docker-compose.yml` nằm ở commit sửa lỗi đi kèm tài liệu này.

## 2. Phát hiện về cổng 6001 (Soketi)

Cổng 6001 là **Soketi**, một WebSocket server tương thích Pusher, dùng cho broadcasting của Laravel (`BROADCAST_CONNECTION=pusher`, `PUSHER_HOST=lg-soketi`). Server PHP phát sự kiện qua mạng Docker nội bộ, nên việc bind `127.0.0.1` không ảnh hưởng gì. Các sự kiện phát đi: `ScoreUpdated`, `MatchStatusChanged` (thể thao), `GameMoveEvent` (cờ caro), `NewCommentEvent`, `CommentVotedEvent`, `UserTypingEvent` và `NotificationReceivedEvent` (forum).

Hiện **không có client nào nghe**: `window.Echo` bị comment trong `resources/js/bootstrap.js`; `resources/js/forum-realtime.js` không được nạp ở đâu; game cờ caro đồng bộ bằng cách gọi API mỗi 1,5 giây; `/broadcasting/auth` trả 500; tài liệu API mobile không nhắc WebSocket. Đây là hạ tầng chạy không dùng. Xem T-207 để quyết định tắt hoặc thiết kế lại.

Trang `resources/views/lamgame/pages/ai-chat.blade.php` (route `/ai`) gọi `/ws/ai`, nhưng nginx không có location `/ws/` và `lg-ohha-ai` không có endpoint WebSocket. Từ T-004 (02/12/2026) `/ai` chuyển hướng về `/ai-tools`.

## 3. Sự cố và bài học trong ngày

### 3.1 CSS trả 404 dù file có trên đĩa
Container `lg-web` bind mount **một file** `docker/nginx/lamgame.conf` vào `/etc/nginx/conf.d/default.conf`. File được sửa sau khi container khởi động nên nginx vẫn chạy cấu hình cũ.

**Quy tắc:** khi sửa file conf nginx, hãy ghi đè **tại chỗ** (cùng inode: `cat > file`, hoặc `python open(..., 'w')`), rồi `docker exec lg-web nginx -t && docker exec lg-web nginx -s reload`. Không dùng `sed -i` hay công cụ thay thế file (tạo inode mới, container vẫn thấy bản cũ). Nếu đã dùng `sed -i`, phải `docker restart lg-web`.

### 3.2 `docker compose up` tự build image nhầm
Dịch vụ `php` trong compose có khối `build:` nhưng không có `image:`. Khi recreate `lg-php`, compose dựng image mới tên `lamgamevn-php` từ `docker/php/Dockerfile` (lúc đó là bản chưa đầy đủ), khác image thật `lamgamevn_php` mà `queue` và `scheduler` đang dùng. Hậu quả khoảng 3 giờ: `lg-php` thiếu WebP, Node/npm và extension `calendar`.

**Đã sửa:** thêm `image: lamgamevn_php` cho dịch vụ `php`, dựng lại Dockerfile đầy đủ, recreate cả ba container. Image cũ giữ tag `lamgamevn_php:backup-20261202`.

### 3.3 Trang 502 khi recreate container `php`
Sau khi recreate, nginx giữ IP cũ của upstream `php:9000` nên các trang động trả 502 khoảng 20 giây. **Đã khắc phục bằng T-011 (02/12/2026):** nginx dùng `resolver` và upstream dạng biến nên tự nhận IP mới, không cần reload khi recreate `php`. Đo thực tế: recreate `lg-php` khi gọi mỗi 0,5 giây cho 0 lỗi trên 135 request.

## 4. Runbook

### 4.1 Sau mỗi lần deploy code
Quy trình đầy đủ khi không dùng CI/CD: [runbooks/MANUAL-BUILD.md](runbooks/MANUAL-BUILD.md).

`validate_timestamps=0` nghĩa là PHP **không tự nhận file đã đổi**. Workflow `deploy.yml` đã có bước `docker restart lg-php`. Nếu deploy tay: `docker restart lg-php`. Nếu sửa `.env`: `docker exec lg-php php artisan config:cache` rồi restart.

### 4.2 Dựng lại image PHP
```bash
cd /data/www/lamgame.vn
docker compose build php                       # tạo lamgamevn_php:latest
docker compose up -d --no-deps php queue scheduler
docker exec lg-web nginx -s reload             # không còn bắt buộc sau T-011, chỉ cần khi sửa file conf
docker exec lg-php composer check-platform-reqs
docker exec lg-php php -r 'var_dump(gd_info()["WebP Support"]);'   # phải là true
```

### 4.3 Quay lại image cũ
```bash
docker tag lamgamevn_php:backup-20261202 lamgamevn_php:latest
docker compose up -d --no-deps php queue scheduler
docker exec lg-web nginx -s reload
```
Có thể xóa tag `backup-20261202` (895 MB) sau vài ngày ổn định: `docker rmi lamgamevn_php:backup-20261202`.

### 4.4 Backup và khôi phục DB
- Tạo tay: `/data/www/lamgame.vn/scripts/backup-db.sh` (cần chạy bằng root, đọc thông tin kết nối từ `.env`).
- Khôi phục vào DB tạm để kiểm tra: `mysql -e 'CREATE DATABASE lamgame_restore'` rồi `zcat storage/app/db-backups/lamgame_YYYYMMDD_HHMMSS.sql.gz | mysql lamgame_restore`.
- Quy trình đầy đủ và backup ngoài máy: T-007.

### 4.5 Log
- Laravel: `storage/logs/laravel-YYYY-MM-DD.log` (giữ 3 ngày), `scheduler.log`, `lottery-scrape.log`, `seo-auto-index.log`...
- nginx: `docker logs lg-web`. Dọn Docker: `/var/log/docker-cleanup.log`. Backup: `storage/logs/db-backup.log`.

### 4.6 Chạy artisan
Luôn chạy trong container: `docker exec lg-php php artisan ...`. PHP trên host là 8.2, container là 8.3.

## 5. Sự cố và hạn chế đã biết

| Vấn đề | Task |
|---|---|
| Bảng `failed_jobs` còn 6.516 dòng `ProcessSharingOutbox` từ 30/10-07/11 | T-009 |
| Backup chưa có bản ngoài máy | T-007 |
| `DELETE /api/banners/{id}` không cần đăng nhập | T-001 |
| Soketi và Mailpit chạy không dùng | T-207 |
| Máy chủ dùng swap nhiều, thiếu RAM khi dùng chung | T-207 |

## 6. Theo dõi lượt truy cập (`visits`)

lamgame dùng gói `shetabit/visitor` ghi mỗi lượt truy cập vào bảng `visits` (kèm headers, cookie, IP). Trên lamgame bảng này hiện rất ít dòng (72.518 dòng, ít hoạt động) và **chưa bị tắt**. Cách tắt không cần sửa code: đặt `'except' => ['*']` trong `config/visitor.php` (`Visitor::visit()` bỏ qua mọi request khớp mẫu). Lý do nên cân nhắc: bảng lưu cả cookie và IP trong cột `headers`, và có thể phình lớn khi lưu lượng tăng. Quyết định bật hay tắt gắn với T-005.

**Cập nhật 03/12/2026 (T-005): đã tắt** (`'except' => ['*']`). Thực tế gói chỉ ghi các trang gốc của Bagisto (1-5 dòng/ngày, phần lớn `/root`). Thay bằng `funnel_events` (không lưu IP, cookie) và báo cáo tuần. Bảng `visits` cũ vẫn giữ.
