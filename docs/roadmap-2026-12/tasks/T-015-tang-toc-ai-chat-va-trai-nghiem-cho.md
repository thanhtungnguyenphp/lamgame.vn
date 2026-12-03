# T-015: Tăng tốc AI Chat và trải nghiệm chờ

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Backend + Frontend |
| Ước lượng | 1 người-ngày (ước lượng thô) |
| Phụ thuộc | T-014 |
| Trạng thái | Đang làm (bắt đầu 03/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Câu trả lời chat của gói free đến trong khoảng 10 giây trong phần lớn trường hợp, người dùng biết hệ thống đang xử lý, và không mất câu trả lời vì tưởng hỏng.

## Bối cảnh và bằng chứng

- 03/12/2026, chủ dự án thử trên web và báo "không được". Log: khách #23 gửi chat lúc 09:36; server trả lời thành công bằng `qwen/qwen3.7-flash` sau **40 giây** (`duration_ms = 40067`, 90/2048 token); nginx ghi **499** (trình duyệt đóng kết nối) cùng lúc trang dashboard được tải lại. Câu trả lời bị mất.
- Chuỗi free lúc đó: `gemma-4-31b-it:free` (luôn 404 vì cài đặt Privacy của tài khoản), `nemotron-3.5-lightning:free` (lỗi lần đó, không rõ lý do vì cảnh báo từng lần thử ghi ở mức warning, `LOG_LEVEL=error`), rồi `qwen3.7-flash`.
- Đo một câu chat (1024 token tối đa): `nemotron:free` 7,0 s (829 token, phần lớn là suy luận), `qwen3.7-flash` 12,9 s, `deepseek-v4.1-flash` 3,2 s, `gpt-4.1-nano` 2,2 s, `mistral-small-3.2` 1,8 s (trả lời quá ngắn).
- JavaScript dashboard (`ai-tools-dashboard.blade.php`) không có giới hạn chờ và chỉ hiện biểu tượng đang gõ.

## Việc cần làm

- [ ] Chuỗi free mới: `nemotron-3.5-lightning:free` → `deepseek/deepseek-v4.1-flash` → `openai/gpt-4.1-nano`; giới hạn thời gian riêng cho model `:free` (20 giây).
- [ ] `AI_CHAT_MAX_TOKENS` mặc định 1024.
- [ ] Ghi lỗi của các lần thử model thất bại vào `ai_tool_histories.metadata` (kể cả khi model sau trả lời được).
- [ ] Dashboard: hiện "AI đang trả lời, có thể mất tới 30 giây"; giới hạn chờ 100 giây với thông báo lỗi rõ ràng.
- [ ] Thử lại qua HTTP thật và trên giao diện.

## Tiêu chí nghiệm thu

- [ ] Chat gói free trả lời dưới 15 giây trong 5 lần thử liên tiếp.
- [ ] Lịch sử ghi lý do khi một model trong chuỗi lỗi.
- [ ] Giao diện hiển thị trạng thái chờ và lỗi quá thời gian.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
