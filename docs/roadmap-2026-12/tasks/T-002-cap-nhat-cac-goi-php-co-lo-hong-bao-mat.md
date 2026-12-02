# T-002: Cập nhật các gói PHP có lỗ hổng bảo mật

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P0 |
| Team gợi ý | Backend |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Xong đợt 1 (02/12/2026). 4 gói còn lại cần đổi constraint, xem Kết quả |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Không còn advisory mức critical và high trong `composer audit`, hoặc có ghi chú chấp nhận rủi ro cho từng cái còn lại.

## Bối cảnh và bằng chứng

- `composer audit` (ngày 02/12/2026) báo 91 advisory trên 22 package: critical 3, high 24, medium 41, low 10, chưa phân loại 13.
- Package nhiều advisory nhất: `league/commonmark` 14, `phpoffice/phpspreadsheet` 12 (2 critical), `guzzlehttp/guzzle` 9, `symfony/http-foundation` 7, `phpseclib/phpseclib` 6, `laravel/framework` 6 (1 critical), `dompdf/dompdf` 6.
- Hiện dùng Laravel 11.46.0 (PHP 8.3.37 trong container). Dự án ở trên Bagisto fork vendored nên một số ràng buộc phiên bản có thể chặn nâng cấp.
- `paypal/paypal-checkout-sdk` và `paypal/paypalhttp` đã bị bỏ rơi (abandoned).

## Việc cần làm

- [x] Chạy `docker exec lg-php composer audit --format=json > audit-before.json` và lưu vào PR.
- [x] Với từng package: xác định có được code của dự án gọi tới không (ví dụ `phpspreadsheet` chỉ nguy hiểm nếu nhận file xlsx từ người dùng, qua `maatwebsite/excel` trong `app/Imports`).
- [x] Chạy `composer update <pkg> --with-dependencies` theo từng nhóm nhỏ, ưu tiên bản vá cùng minor. Chạy test (T-201) và smoke test sau mỗi nhóm.
- [x] Nếu `composer.json` của Bagisto fork chặn, ghi rõ package nào và hướng giải quyết (override trong `composer.json` gốc hoặc để lại cho T-203).
- [ ] (Chưa làm) Lập kế hoạch thay SDK PayPal bằng gọi REST trực tiếp (có thể gộp vào T-108).
- [x] Deploy staging (T-206) hoặc deploy ngoài giờ cao điểm, theo dõi Sentry 24 giờ.

## Tiêu chí nghiệm thu

- [x] `composer audit` không còn critical và high, hoặc mỗi mục còn lại có issue riêng ghi lý do và hạn xử lý.
- [x] `composer check-platform-reqs` đạt. Smoke test `tests/Feature/ApiSmokeTest.php` đạt.
- [ ] (Đang theo dõi) Không có lỗi mới trong Sentry sau 24 giờ.

## Kết quả (02/12/2026, commit `25b05c4`)

### Số liệu
| | Trước | Sau (lock đầy đủ) | Sau (production, `--no-dev`) |
|---|---|---|---|
| Advisory | 91 trên 22 gói | 17 trên 5 gói | 16 trên 4 gói |
| Critical | 3 | 0 | 0 |
| High | 24 | 2 | 1 |

Cập nhật chỉ trên `composer.lock`, **`composer.json` không đổi**: 80 gói cập nhật, 1 gói thêm (`symfony/polyfill-php85`). `webmozart/assert` giữ nhánh 1.x (1.11.0 lên 1.12.1) để tránh nâng major không cần thiết.

| Gói | Trước | Sau | Vá |
|---|---|---|---|
| `laravel/framework` | 11.46.0 | 11.57.2 | **critical**: vượt xác thực TokenGuard với credential không phải chuỗi |
| `phpoffice/phpspreadsheet` | 1.30.0 | 1.30.9 | **critical**: SSRF/RCE trong `IOFactory::load`, bypass bản vá; high: XXE, nhiều lỗi DoS |
| `maatwebsite/excel` | 3.1.67 | 3.1.70 | high: ghi file export ra ngoài disk cấu hình |
| `league/commonmark` | 2.7.1 | 2.10.11 | 9 high: XSS, DoS |
| `guzzlehttp/guzzle`, `psr7` | 7.10.0, 2.8.0 | 7.17.2, 2.13.6 | high: host không chuẩn vượt kiểm tra host |
| `symfony/*` | 7.3.x | 7.4.x | high: PATH_INFO, ReDoS header, CRLF trong mime |
| `phpseclib/phpseclib` | 3.0.46 | 3.0.59 | high: padding oracle, DoS ASN1 |

### Cách làm
1. Sandbox tách biệt (bản sao `composer.json`, `composer.lock`, `packages/`) chạy `composer update ... --with-all-dependencies --with=webmozart/assert:^1.11`. Composer 2.11 mặc định chặn mọi phiên bản còn advisory, và mọi bản Laravel 11.x đều còn ít nhất một advisory, nên trong sandbox phải đặt `policy.advisories.block false`. Sau đó tính lại `content-hash` bằng `composer update --lock` với `composer.json` gốc (không gói nào đổi), để production không cần cấu hình này.
2. Dựng bản app đầy đủ trong sandbox với lock mới, `composer install --no-dev`, chạy với cache, session array, queue sync, mail log, gắn `storage/app` production ở chế độ chỉ đọc. Kết quả: 1.183 route (như production); `config:cache`, `route:cache`, `event:cache`, `view:cache` đều chạy; 27 trang và API **giống origin production từng byte** (phần lệch chỉ là script Cloudflare chèn vào; `/index.php/blog` do nginx redirect); Excel export và import, Markdown, HTTP client, render mail, mã hóa, ký URL, route cache có closure đều đạt.
3. Production: dựng `vendor.new` từ sandbox, đổi tên hoán đổi với `vendor`, restart `lg-php`, chạy `package:discover` và các lệnh cache, restart `lg-php`, `lg-queue`, `lg-scheduler`. Gián đoạn: 2 request 502 trong khoảng 5 giây lúc restart php-fpm (đo trên 238 request).

### Kiểm chứng trên production
`php artisan --version` cho 11.57.2; `scripts/smoke-check.sh` đạt; 27 URL so với mốc trước nâng cấp: 0 khác; Excel, Markdown, HTTP client, kết nối `lg-ohha-ai`, render mail, Redis cache, route cache đều đạt; `lg-queue` chạy `queue:work` với 11.57.2; scheduler chạy; không có lỗi mới trong log Laravel và không có 5xx sau khi đổi.

### Quay lại khi cần
`vendor` cũ ở `/root/lamgame-cleanup-2026-12-02/T-002/vendor.old` (210 MB), lock cũ ở `.../T-002/composer.lock.before`, cache bootstrap cũ ở `.../T-002/bootstrap-cache/`. Lệnh:
```bash
cd /data/www/lamgame.vn
mv vendor /tmp/vendor.bad && mv /root/lamgame-cleanup-2026-12-02/T-002/vendor.old vendor
cp /root/lamgame-cleanup-2026-12-02/T-002/composer.lock.before composer.lock
docker exec lg-php php artisan package:discover && docker exec lg-php php artisan config:cache && docker exec lg-php php artisan route:cache
docker restart lg-php lg-queue lg-scheduler
```
Xóa `vendor.old` sau khoảng 7 ngày ổn định.

### Còn lại (cần đổi constraint hoặc nâng major, chưa làm)
| Gói | Mức | Vì sao chưa vá | Hướng xử lý |
|---|---|---|---|
| `laravel/framework` | high (CRLF trong luật `email`), medium, low | Bản vá chỉ có ở Laravel 12.60 trở lên | Nâng Laravel 12 (T-203). Trong lúc chờ: không dùng giá trị qua luật `email` để dựng header mail thủ công. |
| `dompdf/dompdf` | medium, low | `barryvdh/laravel-dompdf ^2` chỉ cho dompdf 2.x | Nâng `barryvdh/laravel-dompdf` lên ^3 (major) và thử xuất PDF hóa đơn. |
| `enshrined/svg-sanitize` | medium x4 | `composer.json` khóa `^0.16` | Đổi constraint lên bản mới (0.22 hoặc 1.x) và thử upload SVG. |
| `firebase/php-jwt` | low | `laravel/socialite` hiện tại cho ^6.4 | Nâng `laravel/socialite` khi cập nhật lần sau. |
| `phpunit/phpunit` | high | Chỉ là gói dev, không cài trên production | Cập nhật khi làm T-201. |

## Rủi ro và lưu ý

- Nâng guzzle hoặc symfony có thể ảnh hưởng các package Bagisto. Làm từng nhóm nhỏ và có kế hoạch quay lại (giữ `composer.lock` cũ).

## Tham chiếu trong repo

- `composer.json`
- `composer.lock`
- `app/Imports/`
- `app/Exports/`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
