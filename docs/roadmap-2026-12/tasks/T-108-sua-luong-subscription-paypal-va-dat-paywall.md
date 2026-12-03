# T-108: Sửa luồng subscription PayPal và đặt paywall

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Backend + Frontend |
| Ước lượng | 6 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-004](T-004-sua-ai-tools-chay-duoc-tu-dau-den-cuoi.md), [T-103](T-103-chuan-hoa-tien-te-ve-vnd.md) |
| Trạng thái | Đang làm (bắt đầu 03/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Người dùng đăng ký gói trả phí thành công từ đầu đến cuối và bị chặn đúng chỗ khi hết hạn mức.

## Bối cảnh và bằng chứng

- Gói đang bật: Free (0), Pro (9 USD/tháng), Studio (29 USD/tháng). Basic và Enterprise đã tắt (`is_active = 0`).
- `user_subscriptions`: 3 gói Pro ở trạng thái `pending`, 2 gói Pro và 1 gói Basic đã `cancelled`, 1 gói Free `active`. `subscription_transactions`: 3 dòng, tất cả `cancelled`, số tiền 0. Nghĩa là chưa ai hoàn tất thanh toán, và 3 người đã bắt đầu nhưng bỏ dở ở PayPal.
- Mã liên quan: `SubscriptionService` (verify webhook PayPal ở dòng khoảng 183-216), `Api/SubscriptionController` (webhook `POST api/v1/subscription/webhook`), middleware `CheckSubscriptionQuota`.

## Việc cần làm

- [ ] Tái hiện luồng bằng PayPal sandbox: chọn gói, phê duyệt, quay lại, webhook kích hoạt gói. Ghi lại từng bước và nơi bị đứt.
- [ ] Tìm nguyên nhân 3 gói `pending`: người dùng bỏ giữa chừng hay webhook/return không cập nhật trạng thái. Đối chiếu log webhook và PayPal dashboard.
- [ ] Sửa để trạng thái đồng bộ: xử lý `BILLING.SUBSCRIPTION.ACTIVATED`, `CANCELLED`, `PAYMENT.SALE.COMPLETED`, idempotent.
- [ ] Đặt paywall tại điểm hết hạn mức: khi `CheckSubscriptionQuota` chặn thì hiển thị so sánh gói và nút nâng cấp, không chỉ báo lỗi.
- [ ] Trang giá `ai-tools/subscribe` ngắn gọn: 3 gói, lợi ích rõ, giá VND quy đổi kèm USD.
- [ ] Thêm dùng thử 7 ngày cho Pro (cần PayPal plan có trial).
- [ ] Email nhắc người dùng `pending` hoàn tất thanh toán (liên kết T-112).
- [ ] Gửi sự kiện `paywall_view`, `subscribe_click`, `subscribe_success` (T-005).

## Tiêu chí nghiệm thu

- [ ] Một thanh toán subscription thật hoàn tất, gói chuyển `active`, `subscription_transactions` có dòng `completed` với số tiền > 0.
- [ ] Hết hạn mức thì hiển thị paywall; nâng cấp xong dùng tiếp được ngay.
- [ ] Không còn gói `pending` quá 24 giờ không rõ nguyên nhân.

## Rủi ro và lưu ý

- SDK PayPal đang bị bỏ rơi. Cân nhắc gọi REST API trực tiếp.

## Tham chiếu trong repo

- `app/Services/SubscriptionService.php`
- `app/Http/Controllers/Api/SubscriptionController.php`
- `app/Http/Middleware/CheckSubscriptionQuota.php`
- `app/Models/UserSubscription.php`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
