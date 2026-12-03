# T-004: Sửa AI Tools chạy được từ đầu đến cuối

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P0 |
| Team gợi ý | Backend |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Phần mã xong (02/12/2026). Hướng giải quyết: OpenRouter ([T-014](T-014-tich-hop-openrouter-chon-model-theo-goi.md)), chờ `OPENROUTER_API_KEY` |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Người dùng có thể chạy ít nhất công cụ Concept và Chat và nhận kết quả. Mọi lỗi đều được ghi lại và cảnh báo.

## Bối cảnh và bằng chứng

- Bảng `ai_tool_histories` chỉ có 4 dòng từ trước tới nay, của 1 người dùng (3 lượt `concept`, 1 lượt `chat`), tất cả vào tháng 06/2026 và đều lỗi. Không có lượt nào trong 30 ngày qua.
- Lỗi ghi nhận: `403 Method doesn't allow unregistered callers (callers without established identity)`, `404 This model models/gemini-2.0-flash is no longer available`, và 2 lượt `error_message = NULL` (lỗi bị nuốt).
- Dịch vụ `lg-ohha-ai` (II-Agent) đang `healthy`, `/health` trả `{"status":"ok","version":"0.2.0"}`. Laravel gọi qua `II_AGENT_URL=http://lg-ohha-ai:8000`. nginx proxy `/ohha-ai/` tới cùng dịch vụ.
- Chưa biết hiện nay (12/2026) chức năng có chạy hay không vì không có lượt dùng nào sau tháng 06.

## Việc cần làm

- [x] Tái hiện: đăng nhập tài khoản thử, gọi các endpoint `api/v1/ai-chat/message`, `api/v1/ai-chat/stream` và công cụ ở `ai-tools` (xem `LamGamePageController@aiTools`). Lưu request và response vào PR (che key).
- [ ] (Chủ dự án) Kiểm tra cấu hình model và API key phía `lg-ohha-ai` (container của project `ailamgamevn`). Không đưa key vào chat hay commit. Thay model `gemini-2.0-flash` bằng model còn hỗ trợ.
- [x] Khắc phục lỗi bị nuốt: bảo đảm `ai_tool_histories.error_message` luôn có nội dung khi `status != success`, và gửi exception lên Sentry với tag `ai_tool`.
- [x] Đặt synthetic check mỗi 15 phút (cron + request thử, hoặc UptimeRobot) gọi một lượt chat nhỏ, báo khi lỗi.
- [x] Xử lý trang `resources/views/lamgame/pages/ai-chat.blade.php` (gọi `/ws/ai`, không có route nào dẫn tới) hoặc đưa nó vào luồng thật nếu cần.
- [ ] (Chờ AI chạy lại) Ghi lại chi phí mỗi lượt (`cost_usd` đang bằng 0 do chưa có lượt thành công) để dùng cho T-109.

## Tiêu chí nghiệm thu

- [ ] (Bị chặn: Gemini hết tiền) Một người dùng mới chạy được Concept và Chat, thấy kết quả, có dòng `status = success` và `cost_usd > 0` trong `ai_tool_histories`.
- [x] Cố ý gây lỗi (sai key) thì có dòng lỗi có `error_message` và có sự kiện trên Sentry.
- [x] Synthetic check chạy và đã thử báo động ít nhất một lần.

## Kết quả (02/12/2026, commit `d2a9308`)

### Nguyên nhân gốc: hết tiền và sai key, không phải lỗi mã
Thử trực tiếp từng nhà cung cấp đã cấu hình trong `.env` (prompt rất ngắn, không in key):

| Nhà cung cấp | Vai trò | Kết quả |
|---|---|---|
| Gemini `gemini-2.5-flash` | Model chính của AI Tools (`config/ai-tools.php`, mọi gói) | **HTTP 402**: "Your prepayment credits are depleted". Tài khoản trả trước trên Google AI Studio đã hết tiền. |
| OpenAI | Có key nhưng không nằm trong danh sách model | **HTTP 401**: "Incorrect API key provided" |
| DeepSeek | Model dự phòng (`fallback_models`) | Không có `DEEPSEEK_API_KEY` |
| Anthropic | | Không có key |
| `lg-ohha-ai` `/api/chat` | AI Chat trong `/ai-tools/dashboard` | HTTP 500. Log của `lg-ohha-ai` cho thấy nó cũng gọi Gemini và nhận `402 RESOURCE_EXHAUSTED` |

Model `gemini-2.0-flash` (lỗi 404 tháng 06) đã được đổi sang `gemini-2.5-flash` trong cấu hình từ trước, nên lỗi đó không còn.

### Vì sao 6 tháng không ai biết
- AI Chat khi `lg-ohha-ai` trả lỗi: không ghi log, không ghi `ai_tool_histories`, không gửi Sentry.
- AI Tools: chỉ ghi "All configured AI providers failed", mất nguyên nhân thật.
- `LOG_STACK=daily` nên `Log::error` không tới Sentry; lỗi bị bắt trong `try/catch` nên handler không báo.

### Đã sửa
| Hạng mục | Chi tiết |
|---|---|
| `App\Services\AI\AiErrorReporter` (mới) | Che API key trong thông điệp (Gemini để key trong query URL, lỗi kết nối có thể làm lộ key), ghi log, gửi Sentry tối đa 1 lần mỗi 10 phút cho mỗi nguồn. |
| AI Tools (`AiToolsProxyService`) | `error_message` giữ lỗi thật của từng nhà cung cấp; bỏ qua nhà cung cấp chưa có key (trước đây gọi thử DeepSeek không key, tốn thời gian); thông báo cho người dùng: "Dịch vụ AI đang tạm gián đoạn. Lượt dùng của bạn không bị trừ". Hạn mức vốn chỉ bị trừ khi thành công. |
| AI Chat (`AiChatController@message`) | Lỗi được ghi vào `ai_tool_histories` (`status = failed`, có `error_message`), log và Sentry; cùng thông báo cho người dùng. |
| `php artisan ai:health-check` (mới) | Gửi một yêu cầu rất nhỏ tới model chính và tới `lg-ohha-ai`; chạy mỗi 15 phút (`storage/logs/ai-health.log`); chỉ cảnh báo khi trạng thái đổi (hỏng hoặc hồi phục). Kết quả lần cuối trong cache `ai_health:last`. |
| Token của dashboard | Mỗi lần mở `/ai-tools/dashboard` tạo một token Sanctum; nay có hạn 12 giờ; `sanctum:prune-expired --hours=24` chạy 03:45 hằng ngày. 44 token `ai-tools` cũ không có hạn vẫn còn (xem bên dưới). |
| Trang `/ai` | Trang dùng WebSocket `/ws/ai` của II-Agent cũ, không tồn tại (404), nên không thể chạy. Nay chuyển hướng tới `/ai-tools`; file view được giữ lại. (Đính chính: lần đánh giá trước ghi trang này "không có route", thực ra route là `/ai`.) |

### Kiểm chứng (trong transaction có rollback)
AI Tools: `error_message = All configured AI providers failed. gemini-2.5-flash: LLM API error: HTTP 402 Your prepayment credits are depleted... | deepseek-chat: bỏ qua, chưa cấu hình API key`, phản hồi 0,5 giây. AI Chat: HTTP 502, `error_message = ohha-core: HTTP 500 Internal Server Error`. Hạn mức không đổi (`used = 0`). `ai:health-check` báo `FAIL` cho cả hai và gửi cảnh báo đúng một lần. Log không chứa key. `scripts/smoke-check.sh` đạt.

### Chủ dự án cần làm để AI chạy lại
1. **Nạp tiền** cho project Gemini trên Google AI Studio (https://ai.studio/projects), hoặc chuyển sang thanh toán theo mức dùng. Đây là việc chặn cả AI Tools lẫn AI Chat.
2. Thay `OPENAI_API_KEY` bằng key hợp lệ hoặc xóa đi; cân nhắc thêm `DEEPSEEK_API_KEY` để model dự phòng hoạt động. Sau khi sửa `.env`: `docker exec lg-php php artisan config:cache`.
3. Kiểm tra cấu hình `lg-ohha-ai` (project `ailamgamevn`, ngoài phạm vi repo này): nó cũng đang dùng Gemini hết tiền.
4. Sau khi nạp tiền, chạy `docker exec lg-php php artisan ai:health-check`. Hai dòng `OK` là AI đã chạy lại; khi đó hoàn tất nghiệm thu: một người dùng chạy Concept và Chat thành công, có `cost_usd > 0` (dữ liệu cho T-109).

### Còn lại, chưa làm
- 44 token `ai-tools` cũ (của 17 khách) không có hạn. Có thể xóa: khách chỉ cần tải lại dashboard để nhận token mới.
- `AiChatController@stream` (SSE) chưa ghi lỗi như `message`; dashboard hiện không dùng endpoint này.
- Thông báo cho người dùng trong lúc AI hỏng: cân nhắc ẩn nút dùng thử hoặc hiển thị banner "đang bảo trì" dựa vào `ai_health:last`, để không mời người dùng vào một tính năng đang hỏng.

## Rủi ro và lưu ý

- Chi phí API tăng khi mở lại. Đặt hạn mức theo ngày trước khi mở cho nhiều người (xem T-109).

## Tham chiếu trong repo

- `app/Services/AiChatGptService.php`
- `app/Services/AiToolsProxyService.php`
- `app/Http/Controllers/Api/AiChatController.php`
- `config: II_AGENT_URL`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
