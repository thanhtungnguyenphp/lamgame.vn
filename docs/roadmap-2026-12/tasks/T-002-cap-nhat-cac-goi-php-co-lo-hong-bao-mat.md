# T-002: Cập nhật các gói PHP có lỗ hổng bảo mật

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P0 |
| Team gợi ý | Backend |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Đang làm (bắt đầu 02/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Không còn advisory mức critical và high trong `composer audit`, hoặc có ghi chú chấp nhận rủi ro cho từng cái còn lại.

## Bối cảnh và bằng chứng

- `composer audit` (ngày 02/12/2026) báo 91 advisory trên 22 package: critical 3, high 24, medium 41, low 10, chưa phân loại 13.
- Package nhiều advisory nhất: `league/commonmark` 14, `phpoffice/phpspreadsheet` 12 (2 critical), `guzzlehttp/guzzle` 9, `symfony/http-foundation` 7, `phpseclib/phpseclib` 6, `laravel/framework` 6 (1 critical), `dompdf/dompdf` 6.
- Hiện dùng Laravel 11.46.0 (PHP 8.3.37 trong container). Dự án ở trên Bagisto fork vendored nên một số ràng buộc phiên bản có thể chặn nâng cấp.
- `paypal/paypal-checkout-sdk` và `paypal/paypalhttp` đã bị bỏ rơi (abandoned).

## Việc cần làm

- [ ] Chạy `docker exec lg-php composer audit --format=json > audit-before.json` và lưu vào PR.
- [ ] Với từng package: xác định có được code của dự án gọi tới không (ví dụ `phpspreadsheet` chỉ nguy hiểm nếu nhận file xlsx từ người dùng, qua `maatwebsite/excel` trong `app/Imports`).
- [ ] Chạy `composer update <pkg> --with-dependencies` theo từng nhóm nhỏ, ưu tiên bản vá cùng minor. Chạy test (T-201) và smoke test sau mỗi nhóm.
- [ ] Nếu `composer.json` của Bagisto fork chặn, ghi rõ package nào và hướng giải quyết (override trong `composer.json` gốc hoặc để lại cho T-203).
- [ ] Lập kế hoạch thay SDK PayPal bằng gọi REST trực tiếp (có thể gộp vào T-108).
- [ ] Deploy staging (T-206) hoặc deploy ngoài giờ cao điểm, theo dõi Sentry 24 giờ.

## Tiêu chí nghiệm thu

- [ ] `composer audit` không còn critical và high, hoặc mỗi mục còn lại có issue riêng ghi lý do và hạn xử lý.
- [ ] `composer check-platform-reqs` đạt. Smoke test `tests/Feature/ApiSmokeTest.php` đạt.
- [ ] Không có lỗi mới trong Sentry sau 24 giờ.

## Rủi ro và lưu ý

- Nâng guzzle hoặc symfony có thể ảnh hưởng các package Bagisto. Làm từng nhóm nhỏ và có kế hoạch quay lại (giữ `composer.lock` cũ).

## Tham chiếu trong repo

- `composer.json`
- `composer.lock`
- `app/Imports/`
- `app/Exports/`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
