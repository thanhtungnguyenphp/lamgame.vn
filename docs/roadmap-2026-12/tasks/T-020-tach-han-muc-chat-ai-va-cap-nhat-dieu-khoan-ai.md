# T-020: Tách hạn mức chat AI và cập nhật điều khoản nhà cung cấp AI

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Backend + Product |
| Ước lượng | 1 người-ngày (ước lượng thô) |
| Phụ thuộc | T-017, T-019 |
| Trạng thái | Đang làm (bắt đầu 03/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

User gói Free dùng được màn hình AI For Game đủ lâu để thấy giá trị trước khi phải nâng cấp. Điều khoản AI ghi đúng nơi dữ liệu chat được gửi tới.

## Bối cảnh

- Chủ dự án (03/12/2026) đồng ý các đề nghị sau T-019:
  - Tách hạn mức chat khỏi concept và tăng lượt chat.
  - Giữ 2 dòng mới trong mục 4.2 của điều khoản AI.
  - Cập nhật mục 4.3 (nhà cung cấp AI).
  - Giữ nguyên bộ prompt hiện tại.
- Hiện trạng:
  - Chat (`/api/v1/ai-chat/message`) trừ vào `ai_concept` (`config('ai-tools.quota_map.chat')` và 6 chỗ hard-code trong `AiChatController`).
  - Gói Free có `ai_concept = 3`, nên user Free chỉ có **3 câu hỏi/tháng**, dùng chung với công cụ Concept.
  - Mục 4.3 của điều khoản AI (vi/en/de) chỉ ghi OpenAI, Google, Anthropic. Thực tế từ T-014, AI chạy qua OpenRouter và tới nhiều nhà cung cấp (NVIDIA, DeepSeek, OpenAI, Anthropic...).

## Việc cần làm

- [ ] Thêm tính năng hạn mức `ai_chat` vào `features` của các gói qua migration dữ liệu: Free 30, Basic 150, Pro 500, Studio và Enterprise không giới hạn (-1). Không đổi `ai_concept`.
- [ ] `quota_map.chat` thành `ai_chat`; `AiChatController` dùng `ai_chat` (message, stream, config).
- [ ] Màn hình `/ai` hiện số lượt `ai_chat`; landing `/ai-tools` và trang `ai-subscription` hiện dòng "Chat AI".
- [ ] Cập nhật migration seed gói (`2026_03_22_000002`) để môi trường mới có `ai_chat`.
- [ ] Điều khoản AI mục 4.3 (vi/en/de): dữ liệu chat đi qua OpenRouter tới nhà cung cấp model; chỉ chọn nhà cung cấp không dùng dữ liệu để huấn luyện thì tùy cấu hình; liên kết chính sách OpenRouter.
- [ ] Kiểm tra: user Free gửi được quá 3 câu; hết 30 câu trả 403 `quota_exceeded`; Concept vẫn tính riêng.

## Tiêu chí nghiệm thu

- [ ] Gói Free: 30 lượt chat/tháng, Concept vẫn 3 lượt, hai hạn mức đếm riêng.
- [ ] Màn hình `/ai` hiện đúng "x/30 lượt tháng này".
- [ ] Điều khoản AI ghi đúng OpenRouter và các nhà cung cấp model.

## Rủi ro và lưu ý

- Chi phí: chuỗi Free bắt đầu bằng model `:free` (0 USD). Model dự phòng có tính phí, khoảng 0,0005 USD/câu (theo `cost_usd` đo được ở T-015). 30 câu × 100 user Free ≈ 1,5 USD/tháng trong trường hợp xấu nhất. Theo dõi qua `GET /api/manage/ai/stats`.
- Lượt chat đã dùng trong tháng 12 nằm ở `ai_concept`, nên `ai_chat` bắt đầu từ 0 cho mọi user. Coi như tặng thêm lượt.
- Có migration dữ liệu: backup DB trước.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
