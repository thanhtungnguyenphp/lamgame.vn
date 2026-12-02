# T-104: Trang pháp lý và tin cậy cho cửa hàng

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P1 |
| Team gợi ý | Product + Frontend |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Có đủ trang chính sách để người mua và cổng thanh toán tin tưởng, đáp ứng yêu cầu tối thiểu về thương mại điện tử.

## Bối cảnh và bằng chứng

- `docs/FEATURE_AUDIT_REPORT.md` đánh giá Trust và Legal là 'Missing': thiếu trang pháp lý và thủ tục Bộ Công Thương.
- Trên máy làm việc có các trang chưa commit: `resources/views/lamgame/pages/legal/domino-privacy.blade.php`, `domino-terms.blade.php` và `content/domino-*-{vi,en}.blade.php` (thuộc ứng dụng domino, không phải cửa hàng). Có commit 'add privacy' gần nhất.
- Các cổng thanh toán và Google thường yêu cầu chính sách bảo mật, điều khoản, hoàn tiền, thông tin liên hệ rõ ràng.

## Việc cần làm

- [ ] Soạn nội dung (tiếng Việt, có bản tiếng Anh nếu cần): Chính sách bảo mật, Điều khoản sử dụng, Chính sách hoàn tiền và đổi trả sản phẩm số, Chính sách thanh toán, Điều khoản dành cho Seller, Giới thiệu và liên hệ (địa chỉ, mã số thuế).
- [ ] Tạo trang theo mẫu có sẵn (`pages/legal`, kiểm tra cách `LamGamePageController` hoặc CMS đang quản lý trang).
- [ ] Thêm liên kết trong footer và ở trang thanh toán.
- [ ] Tìm hiểu thủ tục thông báo website thương mại điện tử với Bộ Công Thương và nhờ tư vấn pháp lý để xác nhận nội dung.
- [ ] Thêm huy hiệu và liên kết 'đã thông báo Bộ Công Thương' khi hoàn tất.

## Tiêu chí nghiệm thu

- [ ] Các trang truy cập được từ footer và checkout, có thể index.
- [ ] Nội dung được người có trách nhiệm pháp lý duyệt.
- [ ] Cổng thanh toán (T-102) chấp nhận bộ trang này khi đăng ký.

## Rủi ro và lưu ý

- Nội dung pháp lý cần luật sư hoặc người có chuyên môn xem lại; đây không phải việc chỉ của lập trình viên.

## Tham chiếu trong repo

- `docs/FEATURE_AUDIT_REPORT.md`
- `resources/views/lamgame/pages/legal/`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
