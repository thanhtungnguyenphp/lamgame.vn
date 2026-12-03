# T-005: Đo lường doanh thu và phễu chuyển đổi

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P0 |
| Team gợi ý | Backend + Product |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Đang làm (bắt đầu 03/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Có một nơi xem được số đăng ký thật, số xem sản phẩm, đơn trả tiền, lượt chạy AI thành công và subscription trả phí theo tuần.

## Bối cảnh và bằng chứng

- Hiện không có số liệu đáng tin: bảng `visits` của lamgame gần như không ghi (vài dòng mỗi ngày) và không dùng để đo phễu.
- Doanh thu thực: 8 đơn, trong đó 1 đơn trả tiền (1,50 USD, PayPal, 07/10/2026). 3 đơn thử (yopmail), 3 đơn game giá 0, 1 đơn cũ pending. Subscription: không có người trả tiền.
- Đã có tài liệu `docs/ANALYTICS_SETUP.md`. Cần kiểm tra GA4 đang thu những sự kiện nào.

## Việc cần làm

- [ ] Thiết kế danh sách sự kiện GA4: `view_item`, `add_to_cart`, `begin_checkout`, `purchase`, `ai_tool_run`, `ai_quota_reached`, `paywall_view`, `subscribe_click`, `subscribe_success`, `sign_up` (có tham số `verified`).
- [ ] Gắn sự kiện ở frontend (Blade/Alpine) và các điểm server-side khi thanh toán thành công (dùng Measurement Protocol cho `purchase` và `subscribe_success`).
- [ ] Tạo các câu SQL báo cáo (lưu trong `docs/roadmap-2026-12/reports/weekly.sql`): đăng ký theo tuần và tỉ lệ xác minh; đơn theo trạng thái và doanh thu theo ngày; lượt AI theo công cụ, trạng thái và chi phí; subscription theo gói và trạng thái.
- [ ] Thiết lập một báo cáo hằng tuần (email hoặc Slack) từ các câu SQL trên, chạy bằng scheduler.
- [ ] Kết nối Google Search Console và Cloudflare Analytics, ghi lại ai có quyền truy cập.
- [ ] Quyết định có giữ shetabit/visitor hay không (xem ghi chú ở 01-OPERATIONS-CHANGELOG).

## Tiêu chí nghiệm thu

- [ ] Có báo cáo hằng tuần gửi tự động trong 2 tuần liên tiếp.
- [ ] Trong GA4 xem được phễu `view_item` đến `purchase` và `ai_tool_run` đến `subscribe_success` của 7 ngày gần nhất.
- [ ] Số `purchase` trong GA4 khớp số đơn trong DB (sai lệch dưới 5%).

## Rủi ro và lưu ý

- Chặn quảng cáo làm thiếu sự kiện phía client; vì vậy sự kiện `purchase` và `subscribe_success` phải gửi từ server.

## Tham chiếu trong repo

- `docs/ANALYTICS_SETUP.md`
- `app/Services/SiteMetricsService.php`
- `app/Http/Middleware/InjectSiteMetrics.php`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
