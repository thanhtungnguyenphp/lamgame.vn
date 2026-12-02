# T-105: Demo và preview source game, link tải có chữ ký, log tải

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P1 |
| Team gợi ý | Backend + Frontend |
| Ước lượng | 6 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Người mua xem được sản phẩm trước khi mua, và việc tải file được bảo vệ và ghi nhận.

## Bối cảnh và bằng chứng

- `docs/FEATURE_AUDIT_REPORT.md` ghi: thiếu demo/preview, thiếu link tải có chữ ký (signed URL), thiếu log tải. Các file zip sản phẩm nằm ở `storage/app/private/product_downloadable_links`.

## Việc cần làm

- [ ] Demo: cho phép seller đính kèm bản chơi thử (iframe tới game HTML5, video, bộ ảnh) hoặc bản giới hạn. Tận dụng 48 mini game HTML5 trong `packages/games` làm mẫu.
- [ ] Link tải: tạo route tải dùng `URL::temporarySignedRoute` (hết hạn 15 phút), kiểm tra `ProductLicense` hợp lệ và giới hạn số lần tải.
- [ ] Log tải: bảng mới `product_download_logs` (customer_id, product_id, ip, user_agent, created_at) và trang xem cho admin/seller.
- [ ] Email sau mua chứa link tới trang 'Tải xuống của tôi', không chứa link trực tiếp tới file.
- [ ] Kiểm tra phân quyền: người chưa mua không tải được; link hết hạn trả 403.
- [ ] Test tự động cho 3 trường hợp: hợp lệ, hết hạn, chưa mua.

## Tiêu chí nghiệm thu

- [ ] Trang sản phẩm có khu vực demo hoạt động cho ít nhất 5 sản phẩm chủ lực.
- [ ] Link tải hết hạn sau 15 phút, người không có license không tải được.
- [ ] Mỗi lượt tải có dòng log.

## Rủi ro và lưu ý

- Dung lượng và băng thông khi phục vụ demo. Dùng CDN/Cloudflare cho file tĩnh.

## Tham chiếu trong repo

- `app/Services/LicenseService.php`
- `app/Models/ProductLicense.php`
- `storage/app/private/product_downloadable_links`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
