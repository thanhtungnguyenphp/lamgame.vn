# T-109: Tập trung công cụ AI chủ lực và kiểm soát chi phí

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P1 |
| Team gợi ý | Backend + Product |
| Ước lượng | 4 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-004](T-004-sua-ai-tools-chay-duoc-tu-dau-den-cuoi.md) |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Sản phẩm AI có 1-2 công cụ rõ giá trị, hạn mức và chi phí theo dõi được từng người dùng.

## Bối cảnh và bằng chứng

- Hiện có nhiều công cụ (concept, codegen, debug, test, review, chat) nhưng chỉ 2 loại từng được thử (concept, chat) và đều lỗi.
- Có `AiRateLimit` (alias `throttle:ai`) và `CheckSubscriptionQuota`; có cột `cost_usd`, `tokens_input`, `tokens_output` trong `ai_tool_histories`.

## Việc cần làm

- [ ] Chọn 1-2 công cụ giá trị nhất cho nhóm người dùng mục tiêu (game dev Việt). Hỏi ý kiến 5-10 người dùng thật (phỏng vấn ngắn).
- [ ] Ẩn các công cụ còn lại khỏi giao diện chính (giữ code).
- [ ] Định nghĩa hạn mức theo gói (số lượt hoặc token mỗi ngày/tháng) và lưu trong `subscription_plans.features`.
- [ ] Báo cáo chi phí: tổng `cost_usd` theo người dùng, theo gói, theo ngày; ngưỡng cảnh báo khi một người dùng vượt mức hợp lý.
- [ ] Chặn lạm dụng: giới hạn độ dài prompt, số lượt đồng thời, chặn tài khoản chưa xác minh (T-003).
- [ ] Cải thiện onboarding: mẫu prompt và ví dụ kết quả trên trang `ai-tools`.

## Tiêu chí nghiệm thu

- [ ] Giao diện chỉ hiển thị công cụ đã chọn.
- [ ] Có báo cáo chi phí AI hằng ngày và cảnh báo vượt ngưỡng.
- [ ] Biên lợi nhuận mỗi gói (giá gói trừ chi phí AI trung bình) được tính và ghi lại.

## Rủi ro và lưu ý

- Chi phí LLM thay đổi theo nhà cung cấp. Cập nhật bảng giá khi đổi model.

## Tham chiếu trong repo

- `app/Services/AI/`
- `app/Services/PromptTemplateService.php`
- `app/Models/AiToolHistory.php`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
