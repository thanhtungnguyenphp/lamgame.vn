# T-208: Giám sát và cảnh báo

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 2 (tuần 6-14): Nâng nền tảng và giảm nợ kỹ thuật |
| Ưu tiên | P1 |
| Team gợi ý | DevOps |
| Ước lượng | 2 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Phát hiện sự cố trước khi người dùng báo.

## Bối cảnh và bằng chứng

- Đã có Sentry (`SENTRY_TRACES_SAMPLE_RATE=0.1`). Log Laravel giữ 3 ngày (`LOG_DAILY_DAYS=3`).
- Chưa có theo dõi uptime, cảnh báo job lỗi, cảnh báo đĩa và RAM cho riêng lamgame. Có `disk-monitor` chung của máy chủ chạy mỗi 30 phút.

## Việc cần làm

- [ ] Thiết lập uptime check (UptimeRobot, Better Stack) cho `/`, `/api/banners`, `/api/v1/lottery/latest`, `/ai-tools`.
- [ ] Cảnh báo Sentry theo loại lỗi (5xx tăng đột biến, `ai_tool` lỗi, thanh toán lỗi) gửi Slack hoặc email.
- [ ] Cảnh báo `failed_jobs`, queue trễ, scheduler không chạy (heartbeat: mỗi phút ghi một khóa Redis, cảnh báo nếu quá 5 phút).
- [ ] Tăng thời gian giữ log lỗi lên 14 ngày (`LOG_DAILY_DAYS=14`) nhưng giữ logrotate hiện có.
- [ ] Bảng điều khiển tối giản: lỗi, thời gian phản hồi, hàng đợi, đơn hàng trong ngày.

## Tiêu chí nghiệm thu

- [ ] Dừng thử một dịch vụ (ví dụ stop `lg-queue`) thì cảnh báo đến trong 5 phút.
- [ ] Có danh sách người nhận cảnh báo và quy trình xử lý ghi trong runbook.

## Tham chiếu trong repo

- `config/logging.php`
- `.env (SENTRY_*)`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
