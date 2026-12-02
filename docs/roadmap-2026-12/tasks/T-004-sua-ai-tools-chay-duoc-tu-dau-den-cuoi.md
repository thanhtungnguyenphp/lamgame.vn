# T-004: Sửa AI Tools chạy được từ đầu đến cuối

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P0 |
| Team gợi ý | Backend |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Đang làm (bắt đầu 02/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Người dùng có thể chạy ít nhất công cụ Concept và Chat và nhận kết quả. Mọi lỗi đều được ghi lại và cảnh báo.

## Bối cảnh và bằng chứng

- Bảng `ai_tool_histories` chỉ có 4 dòng từ trước tới nay, của 1 người dùng (3 lượt `concept`, 1 lượt `chat`), tất cả vào tháng 06/2026 và đều lỗi. Không có lượt nào trong 30 ngày qua.
- Lỗi ghi nhận: `403 Method doesn't allow unregistered callers (callers without established identity)`, `404 This model models/gemini-2.0-flash is no longer available`, và 2 lượt `error_message = NULL` (lỗi bị nuốt).
- Dịch vụ `lg-ohha-ai` (II-Agent) đang `healthy`, `/health` trả `{"status":"ok","version":"0.2.0"}`. Laravel gọi qua `II_AGENT_URL=http://lg-ohha-ai:8000`. nginx proxy `/ohha-ai/` tới cùng dịch vụ.
- Chưa biết hiện nay (12/2026) chức năng có chạy hay không vì không có lượt dùng nào sau tháng 06.

## Việc cần làm

- [ ] Tái hiện: đăng nhập tài khoản thử, gọi các endpoint `api/v1/ai-chat/message`, `api/v1/ai-chat/stream` và công cụ ở `ai-tools` (xem `LamGamePageController@aiTools`). Lưu request và response vào PR (che key).
- [ ] Kiểm tra cấu hình model và API key phía `lg-ohha-ai` (container của project `ailamgamevn`). Không đưa key vào chat hay commit. Thay model `gemini-2.0-flash` bằng model còn hỗ trợ.
- [ ] Khắc phục lỗi bị nuốt: bảo đảm `ai_tool_histories.error_message` luôn có nội dung khi `status != success`, và gửi exception lên Sentry với tag `ai_tool`.
- [ ] Đặt synthetic check mỗi 15 phút (cron + request thử, hoặc UptimeRobot) gọi một lượt chat nhỏ, báo khi lỗi.
- [ ] Xóa trang mồ côi `resources/views/lamgame/pages/ai-chat.blade.php` (gọi `/ws/ai`, không có route nào dẫn tới) hoặc đưa nó vào luồng thật nếu cần.
- [ ] Ghi lại chi phí mỗi lượt (`cost_usd` đang bằng 0 do chưa có lượt thành công) để dùng cho T-109.

## Tiêu chí nghiệm thu

- [ ] Một người dùng mới chạy được Concept và Chat, thấy kết quả, có dòng `status = success` và `cost_usd > 0` trong `ai_tool_histories`.
- [ ] Cố ý gây lỗi (sai key) thì có dòng lỗi có `error_message` và có sự kiện trên Sentry.
- [ ] Synthetic check chạy và đã thử báo động ít nhất một lần.

## Rủi ro và lưu ý

- Chi phí API tăng khi mở lại. Đặt hạn mức theo ngày trước khi mở cho nhiều người (xem T-109).

## Tham chiếu trong repo

- `app/Services/AiChatGptService.php`
- `app/Services/AiToolsProxyService.php`
- `app/Http/Controllers/Api/AiChatController.php`
- `config: II_AGENT_URL`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
