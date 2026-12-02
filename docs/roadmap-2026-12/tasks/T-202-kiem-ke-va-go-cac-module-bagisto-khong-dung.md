# T-202: Kiểm kê và gỡ các module Bagisto không dùng

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 2 (tuần 6-14): Nâng nền tảng và giảm nợ kỹ thuật |
| Ưu tiên | P1 |
| Team gợi ý | Backend |
| Ước lượng | 5 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-201](T-201-nen-tang-test-cho-cac-duong-tien.md) |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Giảm kích thước và bề mặt tấn công của `packages/` trước khi nâng cấp hoặc thay thế.

## Bối cảnh và bằng chứng

- `packages/` có 3.785 file, khoảng 587.000 dòng PHP/JS, gồm 35 thư mục (Webkul/* và các module riêng như LamGame, games, MagicAI, LemonSqueezy).
- Nhiều module e-commerce có thể không dùng: BookingProduct, Inventory, CartRule, CatalogRule, Tax, Shipping, DataTransfer, Marketing, GDPR, Installer, DebugBar (chỉ là giả thuyết, cần kiểm chứng).

## Việc cần làm

- [ ] Lập bảng cho từng module: có được đăng ký trong `config/concord.php`/`bootstrap/providers.php`, có route, model, migration nào đang có dữ liệu thật.
- [ ] Dùng `php artisan route:list` và log truy cập 30 ngày để xác nhận route nào thực sự được gọi.
- [ ] Với module không dùng: gỡ khỏi provider và composer autoload, giữ migration lịch sử, chạy test và smoke test.
- [ ] Loại bỏ `packages/DebugBar` và các gói không cần ở production (`barryvdh/laravel-debugbar` đã là dev dependency).
- [ ] Làm từng module một, mỗi module một PR.

## Tiêu chí nghiệm thu

- [ ] Có tài liệu kiểm kê (`docs/roadmap-2026-12/BAGISTO_INVENTORY.md`) cho đủ 35 module.
- [ ] Ít nhất 10 module không dùng được gỡ, site chạy ổn định và test xanh.

## Rủi ro và lưu ý

- Gỡ module có migration và dữ liệu liên quan có thể gây lỗi khi `migrate:fresh`. Giữ migration, chỉ gỡ code và provider.

## Tham chiếu trong repo

- `config/concord.php`
- `bootstrap/providers.php`
- `packages/`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
