# T-102: Thanh toán cho người mua Việt Nam

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Backend + Product |
| Ước lượng | 8 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-103](T-103-chuan-hoa-tien-te-ve-vnd.md) |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Quyết định (03/12/2026)

Chủ dự án: PayPal là cổng đang chạy live và được **ưu tiên**. Các cổng khác chủ dự án tự phân tích, đăng ký rồi báo sau. Task này chờ tới lúc đó; việc trước mắt là làm PayPal chạy ổn định (T-108).

## Mục tiêu

Người mua tại Việt Nam thanh toán được bằng VND qua kênh quen thuộc, đơn hàng tự động chuyển sang đã thanh toán.

## Bối cảnh và bằng chứng

- Phương thức hiện có: PayPal (USD, live từ 23/04/2026) và `moneytransfer` (chuyển khoản thủ công). LemonSqueezy chờ xác minh KYC từ 01/07/2026, chưa có kết quả.
- Toàn bộ 7 đơn `moneytransfer` còn `pending` (3 đơn thử + 4 đơn giá 0), tức là chưa có đơn chuyển khoản nào được xử lý thành công. Chỉ 1 đơn PayPal 1,50 USD hoàn tất.
- Người mua Việt thường không dùng PayPal bằng USD.

## Việc cần làm

- [ ] Chọn cổng (xem quyết định ở README): VietQR + đối soát tự động (SePay hoặc Casso, webhook báo có tiền vào) hoặc VNPay / MoMo.
- [ ] Thiết kế luồng: tạo đơn, hiển thị mã QR và nội dung chuyển khoản duy nhất theo mã đơn, nhận webhook, kiểm tra chữ ký và số tiền, chuyển `orders.status` sang `processing` hoặc `completed`, cấp quyền tải (`ProductLicense`) và gửi email.
- [ ] Cài đặt như một payment method của Bagisto (`packages/Webkul/Payment`, tham khảo `packages/Paypal` và `packages/LemonSqueezy`). Webhook đặt ở route công khai có kiểm tra chữ ký, tương tự `LemonSqueezyController` (dòng 111-115).
- [ ] Xử lý trùng lặp webhook (idempotency theo mã giao dịch), đơn quá hạn (tự hủy sau 24 giờ), tiền thiếu hoặc thừa.
- [ ] Gỡ hoặc ẩn phương thức `moneytransfer` thủ công sau khi cổng mới chạy.
- [ ] Test: đơn hàng thử với số tiền nhỏ, webhook gửi 2 lần, sai số tiền, sai chữ ký.
- [ ] Cập nhật trang thanh toán và email xác nhận.

## Tiêu chí nghiệm thu

- [ ] Một giao dịch thật bằng VND hoàn tất và đơn tự chuyển trạng thái, người mua nhận được quyền tải.
- [ ] Webhook gửi lặp không tạo trùng đơn hay trùng quyền tải.
- [ ] Có test tự động cho các trường hợp trên (T-201).
- [ ] Có tài liệu cách đối soát thủ công khi webhook lỗi.

## Rủi ro và lưu ý

- Phí và thời gian duyệt tài khoản cổng thanh toán. Bắt đầu thủ tục sớm, song song với lập trình.
- Cần pháp nhân/giấy tờ theo yêu cầu của cổng.

## Tham chiếu trong repo

- `packages/Webkul/Payment/`
- `packages/Paypal/`
- `packages/LemonSqueezy/src/Http/Controllers/LemonSqueezyController.php`
- `app/Models/ProductLicense.php`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
