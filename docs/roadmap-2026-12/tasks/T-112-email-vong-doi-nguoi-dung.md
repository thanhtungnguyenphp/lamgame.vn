# T-112: Email vòng đời người dùng

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P1 |
| Team gợi ý | Backend |
| Ước lượng | 5 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-003](T-003-chan-bot-dang-ky-tai-khoan.md) |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Người dùng thật được nhắc đúng lúc để dùng thử, mua hoặc quay lại.

## Bối cảnh và bằng chứng

- Hạ tầng email có sẵn (SMTP2GO, 11 lớp Mail như `WelcomeMail`, `VerificationMail`). Queue chạy trên Redis.
- Có 3 gói Pro `pending` (bỏ dở thanh toán) và 4 đơn `pending`, là đối tượng nhắc đầu tiên.

## Việc cần làm

- [ ] Chuỗi chào mừng cho người đã xác minh: ngày 0 (giới thiệu), ngày 2 (3 sản phẩm gợi ý), ngày 5 (dùng thử AI).
- [ ] Nhắc thanh toán dở: đơn `pending` và subscription `pending` sau 1 giờ và 24 giờ (một email mỗi lần, có link tiếp tục).
- [ ] Sự kiện AI: sắp hết hạn mức và đã hết hạn mức, kèm đề xuất nâng cấp.
- [ ] Win-back: không hoạt động 30 ngày.
- [ ] Tuân thủ: link hủy đăng ký, lưu trạng thái đồng ý (`subscribed_to_news_letter`), chỉ gửi cho tài khoản đã xác minh.
- [ ] Theo dõi: tỉ lệ mở, click, chuyển đổi cho từng email; báo cáo gộp vào báo cáo tuần của T-005.

## Tiêu chí nghiệm thu

- [ ] Các chuỗi hoạt động trên môi trường thật cho người dùng đã xác minh.
- [ ] Có thống kê mở/click theo từng email.
- [ ] Không có email gửi cho tài khoản chưa xác minh.

## Rủi ro và lưu ý

- Email bị đánh dấu spam. Cấu hình SPF, DKIM, DMARC cho domain gửi và theo dõi tỉ lệ bounce.

## Tham chiếu trong repo

- `app/Mail/`
- `app/Jobs/`
- `app/Listeners/`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
