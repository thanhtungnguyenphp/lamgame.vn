# T-204: Thay lõi bán hàng Bagisto bằng lõi nhỏ viết bằng Laravel (Epic)

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 2 (tuần 6-14): Nâng nền tảng và giảm nợ kỹ thuật |
| Ưu tiên | P1 |
| Team gợi ý | Backend (lead) + QA |
| Ước lượng | 30 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-201](T-201-nen-tang-test-cho-cac-duong-tien.md), [T-202](T-202-kiem-ke-va-go-cac-module-bagisto-khong-dung.md), [T-203](T-203-spike-nang-laravel-11-len-ban-moi.md) |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Chạy được cửa hàng source game và subscription AI không phụ thuộc Bagisto, giữ nguyên URL và dữ liệu.

## Bối cảnh và bằng chứng

- Dữ liệu giao dịch gần như chưa có: 75 sản phẩm, 8 đơn, 165 khách hàng, 7 subscription. Đây là thời điểm di chuyển rẻ nhất.
- Bagisto cung cấp giỏ hàng, thanh toán, thuế, vận chuyển, khuyến mãi mà một cửa hàng sản phẩm số (source game, subscription) hầu như không dùng.
- Ước lượng 30 người-ngày chỉ là thô; cần chốt lại sau giai đoạn thiết kế.

## Việc cần làm

- [ ] T-204a Thiết kế (4 ngày): mô hình dữ liệu (Product, ProductVersion, Order, OrderItem, Payment, License, Subscription, Seller), sơ đồ luồng, kế hoạch di chuyển dữ liệu, kế hoạch giữ URL (301), danh sách tính năng admin cần thay (Filament hoặc tương đương). Tài liệu được review trước khi làm tiếp.
- [ ] T-204b Lõi dữ liệu và thanh toán (8 ngày): model, migration, repository, tích hợp PayPal, cổng VN (T-102), webhook, license.
- [ ] T-204c Frontend cửa hàng (6 ngày): trang danh mục, chi tiết, giỏ, thanh toán, tài khoản, giữ giao diện và URL hiện tại.
- [ ] T-204d Admin và seller (6 ngày): quản trị sản phẩm, đơn, seller, rút tiền.
- [ ] T-204e Di chuyển dữ liệu và chạy song song (4 ngày): script migrate, đối chiếu, chuyển traffic theo từng phần với feature flag.
- [ ] T-204f Gỡ Bagisto (2 ngày): xóa package, dọn migration, cập nhật tài liệu và CI.

## Tiêu chí nghiệm thu

- [ ] Tài liệu thiết kế được duyệt (cuối T-204a).
- [ ] Toàn bộ luồng mua và subscription chạy trên lõi mới, test xanh, không còn route Bagisto được dùng.
- [ ] Dữ liệu cũ đối chiếu khớp 100% (khách hàng, sản phẩm, đơn, license).

## Rủi ro và lưu ý

- Đây là hạng mục rủi ro cao nhất của kế hoạch. Chỉ bắt đầu sau T-201 và khi doanh thu giai đoạn 1 đã cho thấy hướng đi.
- Cần chốt phạm vi trong T-204a để tránh làm lan rộng.

## Tham chiếu trong repo

- `packages/Webkul/`
- `routes/web.php`
- `docs/ecommerce/`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
