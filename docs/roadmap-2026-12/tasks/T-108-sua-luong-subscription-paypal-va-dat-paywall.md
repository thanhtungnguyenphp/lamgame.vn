# T-108: Sửa luồng subscription PayPal và đặt paywall

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Backend + Frontend |
| Ước lượng | 6 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-004](T-004-sua-ai-tools-chay-duoc-tu-dau-den-cuoi.md), [T-103](T-103-chuan-hoa-tien-te-ve-vnd.md) |
| Trạng thái | Code xong (03/12/2026); chờ 1 thanh toán subscription thật để nghiệm thu |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Người dùng đăng ký gói trả phí thành công từ đầu đến cuối và bị chặn đúng chỗ khi hết hạn mức.

## Bối cảnh và bằng chứng

- Gói đang bật: Free (0), Pro (9 USD/tháng), Studio (29 USD/tháng). Basic và Enterprise đã tắt (`is_active = 0`).
- `user_subscriptions`: 3 gói Pro ở trạng thái `pending`, 2 gói Pro và 1 gói Basic đã `cancelled`, 1 gói Free `active`. `subscription_transactions`: 3 dòng, tất cả `cancelled`, số tiền 0. Nghĩa là chưa ai hoàn tất thanh toán, và 3 người đã bắt đầu nhưng bỏ dở ở PayPal.
- Mã liên quan: `SubscriptionService` (verify webhook PayPal ở dòng khoảng 183-216), `Api/SubscriptionController` (webhook `POST api/v1/subscription/webhook`), middleware `CheckSubscriptionQuota`.

## Việc cần làm

- [x] Tái hiện luồng (không có sandbox; kiểm tra bằng API PayPal live chỉ đọc và PayPal giả lập, xem Kết quả): chọn gói, phê duyệt, quay lại, webhook kích hoạt gói. Ghi lại từng bước và nơi bị đứt.
- [x] Tìm nguyên nhân 3 gói `pending`: người dùng bỏ giữa chừng hay webhook/return không cập nhật trạng thái. Đối chiếu log webhook và PayPal dashboard.
- [x] Sửa để trạng thái đồng bộ: xử lý `BILLING.SUBSCRIPTION.ACTIVATED`, `CANCELLED`, `PAYMENT.SALE.COMPLETED`, idempotent.
- [x] Đặt paywall tại điểm hết hạn mức (màn hình `/ai`): khi `CheckSubscriptionQuota` chặn thì hiển thị so sánh gói và nút nâng cấp, không chỉ báo lỗi.
- [x] Trang giá: giá VND quy đổi kèm USD (T-103). Bảng giá `/ai-tools` giữ nguyên 3 gói đang có.
- [ ] Thêm dùng thử 7 ngày cho Pro (cần PayPal plan có trial). **Chờ chủ dự án quyết định**: phải tạo plan mới trên PayPal live.
- [ ] Email nhắc người dùng `pending` hoàn tất thanh toán: chuyển sang T-112.
- [x] Gửi sự kiện `paywall_view`, `subscribe_click`, `subscribe_success` (T-005; paywall trong `/ai` gửi thêm `paywall_view` và `subscribe_click` với `source=ai_quota`).

## Tiêu chí nghiệm thu

- [ ] Một thanh toán subscription thật hoàn tất, gói chuyển `active`, `subscription_transactions` có dòng `completed` với số tiền > 0.
- [x] Hết hạn mức thì hiển thị paywall; nâng cấp xong dùng tiếp được ngay (đã kiểm tra hạn mức đổi sang Pro 500 ngay khi kích hoạt).
- [x] Không còn gói `pending` quá 24 giờ không rõ nguyên nhân (`subscription:sync` mỗi giờ).

## Rủi ro và lưu ý

- SDK PayPal đang bị bỏ rơi. Cân nhắc gọi REST API trực tiếp.

## Tham chiếu trong repo

- `app/Services/SubscriptionService.php`
- `app/Http/Controllers/Api/SubscriptionController.php`
- `app/Http/Middleware/CheckSubscriptionQuota.php`
- `app/Models/UserSubscription.php`

## Kết quả (03/12/2026)

Chủ dự án: PayPal live là cổng ưu tiên.

### Hiện trạng PayPal live (kiểm tra bằng API, chỉ đọc)

- Cả 2 cổng đều chạy live:
  - Marketplace: Smart Button, `sandbox = 0`.
  - Subscription: `PAYPAL_SUBSCRIPTION_SANDBOX=false`, `https://api-m.paypal.com`, OAuth 200.
- Plan trên PayPal đều `ACTIVE`: Pro `P-8J79…` 9 USD/tháng, Studio `P-1M39…` 29 USD/tháng (tên trên PayPal là "LamGame Business"), Basic 5 USD (đã tắt trên web).
- Webhook `00T89677MB0840540` (= `PAYPAL_WEBHOOK_ID`) trỏ đúng `https://lamgame.vn/api/v1/subscription/webhook`, nhận 5 sự kiện ACTIVATED, CANCELLED, EXPIRED, SUSPENDED, PAYMENT.SALE.COMPLETED.
- PayPal live chưa có webhook event nào: chưa từng có ai hoàn tất subscription trên live.
- 6 gói cũ (`pending` #1, #5, #7 và `cancelled` #2, #3, #6) đều trả 404 trên PayPal live. Chúng được tạo thời còn sandbox hoặc bị bỏ trước khi duyệt.

### Lỗi tìm thấy và đã sửa

1. **Webhook luôn lỗi 500 từ tháng 4/2026** (commit `4a8294c`). `SubscriptionService` thiếu `use Illuminate\Http\Request;`, nên `verifyWebhookSignature(Request $request)` ném TypeError trước khi xử lý. Mọi webhook (kích hoạt, gia hạn, hủy) đều chưa bao giờ chạy. Đã kiểm tra trên production: trước khi sửa trả 500, sau khi sửa trả 400 khi chữ ký sai.
2. **Xác minh chữ ký có thể sai.** Code cũ gửi `$request->all()` (mảng đã parse rồi encode lại), làm đổi số và cách escape so với JSON PayPal ký. Nay nhúng nguyên văn body gốc.
3. **`scopeActive` bỏ qua `ends_at`.** Gói trả phí bị hủy mà mất webhook sẽ dùng được mãi mãi. Nay gói hết hiệu lực sau `ends_at` + 3 ngày ân hạn (chờ PayPal thử thu lại).
4. **Hủy gói cắt quyền ngay** dù tháng đó đã trả tiền. Nay vẫn dùng tới hết kỳ: đặt `cancelled_at`, giữ `status = active`, rồi `expireOverdue()` kết thúc khi hết hạn.
5. **Đổi gói (Pro sang Studio) không hủy gói cũ trên PayPal**, nên PayPal thu cả hai. Nay khi kích hoạt gói mới, gói trả phí cũ được hủy trên PayPal.
6. **`subscribeFree()` hủy gói trả phí ở phía web nhưng PayPal vẫn thu tiền.** Nay từ chối (422 hoặc thông báo) khi đang có gói trả phí.
7. **`PAYMENT.SALE.COMPLETED` không chống trùng** (PayPal gửi lại webhook): tạo nhiều giao dịch, mỗi lần cộng thêm 1 tháng. Nay chống trùng theo `paypal_transaction_id`, và `ends_at` lấy theo `next_billing_time` của PayPal.
8. **Trang quay về từ PayPal báo "chưa xác nhận"** khi PayPal còn ở trạng thái `APPROVED` vài giây trước khi `ACTIVE`. Nay chờ tối đa khoảng 6 giây; nếu chưa xong thì báo "đang kích hoạt", và webhook hoặc sync sẽ hoàn tất.
9. **Kích hoạt chạy đồng thời** (return URL và webhook cùng lúc) có thể đếm trùng. Nay khóa dòng trong transaction.

### Đã thêm

- **`php artisan subscription:sync`** (`--dry-run`), chạy mỗi giờ (phút 07):
  - Gói `pending`: ACTIVE trên PayPal thì kích hoạt; chưa duyệt quá 24 giờ hoặc PayPal không có thì chuyển `expired`.
  - Gói `active` trả phí: `ends_at` theo PayPal; CANCELLED hoặc EXPIRED thì xử lý tương ứng.
  - Quá hạn + ân hạn thì `expired`.
  - Webhook vì vậy không còn là điểm hỏng duy nhất.
- **Kênh log `subscription`** (`storage/logs/subscription-*.log`, mức info, giữ 90 ngày): webhook, kích hoạt, hủy trên PayPal, sync. Cảnh báo sai chữ ký webhook trước đây ghi mức warning nên bị `LOG_LEVEL=error` bỏ mất.
- **Paywall trong `/ai`:** khi chat trả 403 `quota_exceeded`, hiện thẻ "Bạn đã dùng hết N lượt chat tháng này".
  - Các gói cao hơn gói hiện tại, kèm giá VND, giá USD thực thu, số lượt chat và nút "Nâng cấp" (`/ai-tools/subscribe?plan=…`).
  - Link so sánh gói; gửi sự kiện `paywall_view` và `subscribe_click`.
  - Có bản vi/en/de.

### Kiểm tra

- **Chạy thật lần đầu:** `subscription:sync` chạy theo lịch lúc 18:07 ngày 03/12 và chuyển 3 gói `pending` cũ (#1, #5, #7, PayPal 404) sang `expired`. Không đổi gói nào khác; 2 gói Free `active` giữ nguyên.
- **15/15 bước đạt** với PayPal giả lập (`Http::fake`, không gọi PayPal thật), trong transaction rồi rollback:
  - Kích hoạt từ return, webhook và sync chỉ một lần, `ends_at` theo PayPal; Free được thay; `subscribe_success` 1 lần; hạn mức chat đổi sang 500 ngay.
  - Thanh toán gửi lại chỉ ghi 1 giao dịch 9,00 USD.
  - Free bị từ chối khi đang có Pro.
  - Nâng cấp sang Studio: Pro bị hủy trên PayPal.
  - Hủy: vẫn dùng tới hết kỳ; webhook hủy gửi lại bị bỏ qua.
  - Trong 3 ngày ân hạn vẫn còn Studio; sau đó `expired` và về Free.
  - Sync: chưa duyệt quá 24 giờ thì expired, APPROVED thì chờ, PayPal không có thì expired; APPROVED chuyển ACTIVE thì kích hoạt.
  - Xác minh webhook gửi nguyên văn event (giữ `1.0`); thiếu header PayPal thì bị từ chối.
- **Paywall trên trình duyệt** (khách tạm đã dùng 30/30 lượt, desktop 1280 px và mobile 375 px):
  - Hiện Pro 225.000 ₫/tháng ($9.00), 500 lượt và Studio 725.000 ₫/tháng ($29.00), không giới hạn; link đúng.
  - Không cuộn ngang, không lỗi JS. Khách tạm và dữ liệu đã xóa.
- **Webhook production:** 500 trước khi sửa, 400 sau khi sửa. `smoke-check.sh` đạt.

### Sự cố trong lúc làm

Một script sửa code đã xóa nhầm hàm `ensurePlan()` khoảng 10 phút (khoảng 18:05 đến 18:15 ngày 03/12). Trong khoảng đó chat AI của khách đã đăng nhập sẽ lỗi 500. Bài test phát hiện, hàm được khôi phục từ commit trước. Đã kiểm tra: không có request chat AI hay lượt mở `/ai` nào trong khoảng đó, không có log lỗi.

### Còn chờ

1. **Nghiệm thu bằng 1 thanh toán thật** (chủ dự án hoặc người thân mua Pro 9 USD, có thể hủy ngay sau đó và vẫn dùng tới hết tháng). Sau đó kiểm tra:
   - `user_subscriptions` có gói `active` với `ends_at` khoảng 1 tháng sau.
   - `subscription_transactions` có dòng `completed` 9,00 USD.
   - `storage/logs/subscription-*.log` có `webhook` ACTIVATED và PAYMENT.SALE.COMPLETED. Nếu thấy `webhook signature verification failed` thì báo lại.
2. Dùng thử 7 ngày: cần tạo plan mới có trial trên PayPal live. Chờ chủ dự án.
3. Email nhắc gói `pending`: T-112.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
