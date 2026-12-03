# T-014: Tích hợp OpenRouter, chọn model theo gói

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Backend |
| Ước lượng | 2 người-ngày (ước lượng thô) |
| Phụ thuộc | T-004 |
| Trạng thái | Đang làm (bắt đầu 02/12/2026) |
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

- [ ] Thêm nhà cung cấp OpenRouter vào `AiToolsProxyService` (model có dạng `hãng/model`), ghi chi phí thật từ OpenRouter.
- [ ] Chuỗi model theo gói và loại tác vụ (`default`, `code`) trong `config/ai-tools.php`, ghi đè được bằng biến môi trường.
- [ ] Chuyển model kế tiếp khi lỗi hoặc câu trả lời rỗng; ghi lỗi từng model.
- [ ] AI Chat chạy trực tiếp qua chuỗi model (`AI_CHAT_DRIVER=direct`), có nhớ hội thoại ngắn, không phụ thuộc `lg-ohha-ai`.
- [ ] `ai:health-check` kiểm tra key và hạn mức OpenRouter bằng `GET /api/v1/key` (không tốn token, không dùng hết hạn mức free).
- [ ] Viết tài liệu luồng vận hành và mã: `docs/ai/README.md`.

## Tiêu chí nghiệm thu

- [ ] Có `OPENROUTER_API_KEY`: khách gói free chạy được Concept và Chat bằng model free, `ai_tool_histories` có `model_used` là model OpenRouter.
- [ ] Model đầu chuỗi lỗi thì chuyển sang model kế tiếp và vẫn trả kết quả.
- [ ] Khi không có key OpenRouter, hệ thống dùng cấu hình cũ như trước (không hỏng thêm).
- [ ] Có tài liệu luồng và mã, đủ để người mới đổi model hay thêm nhà cung cấp.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
