# T-005: Đo lường doanh thu và phễu chuyển đổi

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P0 |
| Team gợi ý | Backend + Product |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Phần code xong (03/12/2026); chờ chủ dự án: email nhận báo cáo, GA4 API secret, Search Console/Cloudflare, và 2 tuần báo cáo liên tiếp |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Có một nơi xem được số đăng ký thật, số xem sản phẩm, đơn trả tiền, lượt chạy AI thành công và subscription trả phí theo tuần.

## Bối cảnh và bằng chứng

- Hiện không có số liệu đáng tin: bảng `visits` của lamgame gần như không ghi (vài dòng mỗi ngày) và không dùng để đo phễu.
- Doanh thu thực: 8 đơn, trong đó 1 đơn trả tiền (1,50 USD, PayPal, 07/10/2026). 3 đơn thử (yopmail), 3 đơn game giá 0, 1 đơn cũ pending. Subscription: không có người trả tiền.
- Đã có tài liệu `docs/ANALYTICS_SETUP.md`. Cần kiểm tra GA4 đang thu những sự kiện nào.

## Việc cần làm

- [x] Thiết kế danh sách sự kiện GA4: `view_item`, `add_to_cart`, `begin_checkout`, `purchase`, `ai_tool_run`, `ai_quota_reached`, `paywall_view`, `subscribe_click`, `subscribe_success`, `sign_up` (có tham số `verified`).
- [x] Gắn sự kiện ở frontend (Blade/Alpine) và các điểm server-side khi thanh toán thành công (dùng Measurement Protocol cho `purchase` và `subscribe_success`).
- [x] Tạo các câu SQL báo cáo (lưu trong `docs/roadmap-2026-12/reports/weekly.sql`): đăng ký theo tuần và tỉ lệ xác minh; đơn theo trạng thái và doanh thu theo ngày; lượt AI theo công cụ, trạng thái và chi phí; subscription theo gói và trạng thái.
- [x] Thiết lập một báo cáo hằng tuần (email hoặc Slack) từ các câu SQL trên, chạy bằng scheduler.
- [ ] Kết nối Google Search Console và Cloudflare Analytics, ghi lại ai có quyền truy cập. **Việc của chủ dự án** (cần tài khoản Google/Cloudflare); repo hiện chỉ dùng IndexNow và robots.txt, chưa có Search Console API.
- [x] Quyết định có giữ shetabit/visitor hay không (xem ghi chú ở 01-OPERATIONS-CHANGELOG).

## Tiêu chí nghiệm thu

- [ ] Có báo cáo hằng tuần gửi tự động trong 2 tuần liên tiếp.
- [ ] Trong GA4 xem được phễu `view_item` đến `purchase` và `ai_tool_run` đến `subscribe_success` của 7 ngày gần nhất.
- [ ] ~~Số `purchase` trong GA4 khớp số đơn trong DB (sai lệch dưới 5%).~~ Không đạt được theo thiết kế: GA4 chỉ chạy khi khách đồng ý cookie, nên GA4 luôn đếm thiếu. Đổi thành: báo cáo tuần (DB) là nguồn đúng; GA4 dùng cho nguồn truy cập. **Đề xuất, chờ chủ dự án xác nhận.**

## Rủi ro và lưu ý

- Chặn quảng cáo làm thiếu sự kiện phía client; vì vậy sự kiện `purchase` và `subscribe_success` phải gửi từ server.

## Tham chiếu trong repo

- `docs/ANALYTICS_SETUP.md`
- `app/Services/SiteMetricsService.php`
- `app/Http/Middleware/InjectSiteMetrics.php`

## Kết quả (03/12/2026)

Cách làm:

- Số kinh doanh (đăng ký, đơn đã trả tiền, lượt AI, subscription) đọc thẳng từ bảng gốc trong DB, là nguồn đúng.
- Các bước trung gian (xem sản phẩm, giỏ, thanh toán, bảng giá, bấm đăng ký, chạm hạn mức) ghi phía server vào bảng mới `funnel_events`.
- GA4 phía trình duyệt giữ nguyên. Đã thêm GA4 phía server cho `purchase` và `subscribe_success`, nhưng chỉ gửi khi khách đã đồng ý cookie.
- Chi tiết: `docs/ANALYTICS_SETUP.md` mục "Đo lường doanh thu và phễu (T-005)".

Đã làm:

- **Ghi sự kiện:**
  - Migration `2026_12_03_180000_create_funnel_events_table` (đã backup DB trước), model `FunnelEvent` (tự xóa sau 400 ngày).
  - `App\Services\Analytics\FunnelTracker`: lọc bot, mỗi khách mỗi bước chỉ đếm 1 lần trong 30 phút, không lưu IP/user agent/cookie, không bao giờ làm lỗi trang.
  - Middleware `RecordFunnelEvents` (nhóm web và api) ghi theo tên route.
  - Listener `TrackAddToCart`.
  - `ai_quota_reached` trong `AiChatController` và `AiToolsController`.
  - `subscribe_success` trong `SubscriptionService::activateSubscription()`: chỉ đếm lần kích hoạt đầu tiên, vì PayPal gọi cả return URL và webhook.
- **GA4 Measurement Protocol:** `Ga4MeasurementProtocol` và listener `TrackPaidOrder`. Cần `GA4_API_SECRET` và cookie `_ga`. Mỗi đơn hoặc gói chỉ gửi 1 lần.
- **Báo cáo tuần:**
  - `FunnelReportService` tính số tuần này so với tuần trước. Loại tài khoản thử (yopmail, `.invalid`, `example.*`). Doanh thu nhóm theo tiền tệ cho tới khi xong T-103.
  - Lệnh `report:weekly` lưu `storage/app/reports/weekly/YYYY-Www.json` và gửi email `WeeklyReportMail` (`WEEKLY_REPORT_TO`).
  - Lịch: thứ Hai 08:00 (Asia/Ho_Chi_Minh).
- **API cho app quản lý:** `GET /api/manage/metrics/weekly?week=&weeks=` (`X-Api-Key`), có trend tối đa 12 tuần.
- **SQL:** `reports/weekly.sql` gồm 7 nhóm câu truy vấn, đã chạy thử cả 8 câu không lỗi.
- **shetabit/visitor:** đã tắt (`except => ['*']`); bảng `visits` vẫn giữ.

Kiểm tra:

- **HTTP thật qua Cloudflare:**
  - Xem source game, bảng giá, `/ai`, bấm đăng ký gói đều được ghi cùng một visitor.
  - Tải lại trang không đếm trùng; trang 404 không ghi; Googlebot và `curl` không ghi.
  - 4 sự kiện thử đã được xóa sau khi kiểm tra.
- **Trong transaction rồi rollback:** 17 bước đạt.
  - Bot và tên sự kiện lạ bị bỏ qua; props cá nhân (email, prompt) và props không phải giá trị đơn bị bỏ.
  - `add_to_cart` được ghi từ event; `ai_quota_reached` được ghi khi chat trả 403.
  - `subscribe_success` chỉ ghi 1 lần dù kích hoạt 2 lần.
  - GA4 không gửi khi chưa có secret; đọc đúng client id từ cookie `_ga`.
  - Báo cáo: gói Pro mới cho MRR 9 USD; giỏ hàng ẩn danh được đếm; email thử bị loại.
  - API: 401 khi không có key; có trend 4 tuần; `weeks` > 12 trả 422.
  - Email render đúng; đã xem ảnh chụp.
- **Báo cáo tuần thật W48** (24-30/11): 9 đăng ký (7 đã xác minh), 0 đơn trả tiền, 0 lượt AI, 0 gói trả phí. Phễu bắt đầu có số từ 03/12.

Còn chờ chủ dự án:

1. Email nhận báo cáo (`WEEKLY_REPORT_TO`). Chưa có thì báo cáo vẫn được lưu file và xem được qua API, nhưng không gửi email.
2. (Tùy chọn) `GA4_API_SECRET` để GA4 nhận `purchase` và `subscribe_success` từ server.
3. Kết nối Search Console và Cloudflare Analytics.
4. Tiêu chí "2 tuần báo cáo liên tiếp": tự đạt vào thứ Hai 08/12 và 15/12 nếu đã có email.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
