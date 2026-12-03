# T-014: Tích hợp OpenRouter, chọn model theo gói

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Backend |
| Ước lượng | 2 người-ngày (ước lượng thô) |
| Phụ thuộc | T-004 |
| Trạng thái | Mở lại (03/12/2026): thử qua HTTP thật, API AI trả 500 (rate limiter `ai` chưa định nghĩa), đang sửa |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

AI Tools và AI Chat chạy qua OpenRouter (chủ dự án đang dùng). Model được chọn theo gói: gói dùng thử ưu tiên model free và rẻ, gói cao hơn dùng dần các model nâng cao. Khi một model lỗi (hết hạn mức free, 429, lỗi nhà cung cấp, câu trả lời rỗng) thì tự chuyển sang model kế tiếp trong chuỗi.

## Bối cảnh và bằng chứng

- T-004 (02/12/2026): AI hỏng vì tài khoản Gemini trả trước hết tiền (402) và key OpenAI sai (401). AI Chat đi qua `lg-ohha-ai` (dự án khác), cũng dùng Gemini.
- Chủ dự án yêu cầu (02/12/2026): thêm OpenRouter theo cơ chế chọn model; bản thử nghiệm ưu tiên model free, rẻ, rồi chuyển dần đến model nâng cao. Viết tài liệu luồng vận hành và mã của chức năng AI.
- OpenRouter (02/12/2026): 469 model, 11 model `:free`. API tương thích OpenAI (`/api/v1/chat/completions`), trả chi phí thật nếu gửi `usage.include = true`, và có `GET /api/v1/key` để kiểm tra key và hạn mức mà không tốn token.
- Hạn mức gói (`subscription_plans.features`): free 3 lượt concept mỗi tháng; pro 100 concept, 50 codegen; studio không giới hạn (`-1`).
- `.env` của lamgame và `lg-ohha-ai` chưa có `OPENROUTER_API_KEY` (biến của `lg-ohha-ai` để trống).

## Việc cần làm

- [x] Thêm nhà cung cấp OpenRouter vào `AiToolsProxyService` (model có dạng `hãng/model`), ghi chi phí thật từ OpenRouter.
- [x] Chuỗi model theo gói và loại tác vụ (`default`, `code`) trong `config/ai-tools.php`, ghi đè được bằng biến môi trường.
- [x] Chuyển model kế tiếp khi lỗi hoặc câu trả lời rỗng; ghi lỗi từng model.
- [x] AI Chat chạy trực tiếp qua chuỗi model (`AI_CHAT_DRIVER=direct`), có nhớ hội thoại ngắn, không phụ thuộc `lg-ohha-ai`.
- [x] `ai:health-check` kiểm tra key và hạn mức OpenRouter bằng `GET /api/v1/key` (không tốn token, không dùng hết hạn mức free).
- [x] Viết tài liệu luồng vận hành và mã: `docs/ai/README.md`.

## Tiêu chí nghiệm thu

- [x] Có `OPENROUTER_API_KEY`: khách gói free chạy được Concept và Chat bằng model free, `ai_tool_histories` có `model_used` là model OpenRouter.
- [x] Model đầu chuỗi lỗi thì chuyển sang model kế tiếp và vẫn trả kết quả.
- [x] Khi không có key OpenRouter, hệ thống dùng cấu hình cũ như trước (không hỏng thêm).
- [x] Có tài liệu luồng và mã, đủ để người mới đổi model hay thêm nhà cung cấp.

## Kết quả (02/12/2026)

Commit `395d5df` (OpenRouter, chuỗi model), `780f992` (tự kích hoạt gói Free). Tài liệu luồng vận hành và mã: [docs/ai/README.md](../../ai/README.md).

**Đã làm**
- Nhà cung cấp OpenRouter trong `AiToolsProxyService`: id dạng `hãng/model` đi qua OpenRouter (kiểm tra trước nhánh DeepSeek trực tiếp để `deepseek/...` không bị gửi nhầm), ghi chi phí thật (`usage.include`), `reasoning.effort = low`.
- Chuỗi model theo gói và loại tác vụ trong `config/ai-tools.php` (`openrouter.chains`), ghi đè bằng `AI_CHAIN_<GÓI>_<LOẠI>`. Gói free bắt đầu bằng `google/gemma-4-31b-it:free`, `nvidia/nemotron-3.5-lightning:free`, rồi `qwen/qwen3.7-flash`; pro dùng `deepseek/deepseek-v3.2` và `qwen/qwen3-coder-next`; studio dùng `openai/gpt-5-mini` và `anthropic/claude-sonnet-4.6`. Cả 19 id đã đối chiếu với danh sách model thật của OpenRouter.
- Chuyển model kế tiếp khi lỗi, 429, OpenRouter trả object `error` trong phản hồi 200, hoặc câu trả lời rỗng. Model OpenRouter chỉ thử một lần mỗi model.
- AI Chat `AI_CHAT_DRIVER=direct`: dùng chuỗi `default`, nhớ 10 tin gần nhất trong cache 120 phút, ghi model, token, chi phí.
- `ai:health-check`: với OpenRouter kiểm tra `GET /key` (key hợp lệ, credit còn lại) mà không tốn token và không dùng hạn mức free; `--deep` gửi một câu hỏi thật.
- Migration: `ai_tool_histories.model_used` từ 50 lên 120 ký tự.
- **Phát hiện và sửa thêm:** 73 trên 74 khách đã xác minh không dùng được AI vì gói Free chỉ được kích hoạt khi khách tự chọn ở `/ai-tools/subscribe` (không có gói thì `checkQuota` trả hạn mức 0). Thêm `SubscriptionService::ensurePlan()`: khách chưa có gói được kích hoạt gói Free khi dùng AI lần đầu; khách đã có gói không bị ảnh hưởng.

**Kiểm chứng** (Http::fake, trong transaction có rollback, không gọi ra ngoài): thứ tự chuỗi theo gói; 429 ở model 1 chuyển sang model 2; câu trả lời rỗng, lỗi trong phản hồi 200, 402 đều chuyển tiếp và được ghi vào `error_message`; chi phí thật được ghi; hạn mức chỉ trừ khi thành công; chat direct gửi kèm lịch sử ở lượt sau; `deepseek/...` đi tới openrouter.ai; `GET /key` OK và báo lỗi 401 đúng. Endpoint thật của OpenRouter trả 401 khi không có key, khớp với cách xử lý. Không có key thì hệ thống dùng cấu hình cũ như trước; `scripts/smoke-check.sh` đạt.

**Bật trên production (02/12/2026):** đã thêm `OPENROUTER_API_KEY` và `AI_CHAT_DRIVER=direct` vào `.env` (file không nằm trong git), `config:cache`, restart `lg-php lg-queue`. `ai:health-check`: key hợp lệ, credit 50 USD.

Chạy thật (trong transaction có rollback, không trừ lượt):
- AI Tools concept, gói free: `gemma-4-31b-it:free` bị chặn (404, 40 ms), tự chuyển sang `nvidia/nemotron-3.5-lightning:free`, trả lời tiếng Việt trong 13,3 giây, 136/1.411 token, chi phí 0 USD.
- AI Chat (direct): trả lời trong 8,2 giây; lượt 2 trong cùng phiên giữ được ngữ cảnh lượt 1.
- Thử từng model của các chuỗi (256 token): 8/9 OK (`nemotron-3.5-lightning:free`, `qwen3.7-flash`, `deepseek-v4.1-flash`, `qwen3-coder-30b-a3b-instruct`, `deepseek-v3.2`, `qwen3-coder-next`, `gpt-5-mini`, `claude-sonnet-4.6`); tổng chi phí khoảng 0,0002 USD.
- `google/gemma-4-31b-it:free` lỗi `404 0 endpoints ... matching your guardrail restrictions and data policy`: cài đặt quyền riêng tư của tài khoản OpenRouter đang chặn các endpoint free có thể lưu hoặc dùng dữ liệu đầu vào. Muốn dùng: OpenRouter > Settings > Privacy, cho phép endpoint free (cân nhắc chính sách dữ liệu với khách hàng). Nếu không đổi, có thể bỏ model này khỏi chuỗi bằng `AI_CHAIN_FREE_DEFAULT` và `AI_CHAIN_FREE_CODE`.
- Sửa thêm (commit sau `5e80e69`): `probe()` dùng 256 token thay vì 16, vì model có suy luận dùng hết 16 token cho phần suy nghĩ và trả câu rỗng.

**Lưu ý chi phí:** gói studio không giới hạn lượt và chuỗi code bắt đầu bằng `claude-sonnet-4.6` (khoảng 0,033 USD/yêu cầu). Khoảng 880 yêu cầu code mỗi tháng đã bằng giá gói. Xem T-109.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
