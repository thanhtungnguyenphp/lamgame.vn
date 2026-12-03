# T-015: Tăng tốc AI Chat và trải nghiệm chờ

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Backend + Frontend |
| Ước lượng | 1 người-ngày (ước lượng thô) |
| Phụ thuộc | T-014 |
| Trạng thái | Xong (03/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Câu trả lời chat của gói free đến trong khoảng 10 giây trong phần lớn trường hợp, người dùng biết hệ thống đang xử lý, và không mất câu trả lời vì tưởng hỏng.

## Bối cảnh và bằng chứng

- 03/12/2026, chủ dự án thử trên web và báo "không được". Log: khách #23 gửi chat lúc 09:36; server trả lời thành công bằng `qwen/qwen3.7-flash` sau **40 giây** (`duration_ms = 40067`, 90/2048 token); nginx ghi **499** (trình duyệt đóng kết nối) cùng lúc trang dashboard được tải lại. Câu trả lời bị mất.
- Chuỗi free lúc đó: `gemma-4-31b-it:free` (luôn 404 vì cài đặt Privacy của tài khoản), `nemotron-3.5-lightning:free` (lỗi lần đó, không rõ lý do vì cảnh báo từng lần thử ghi ở mức warning, `LOG_LEVEL=error`), rồi `qwen3.7-flash`.
- Đo một câu chat (1024 token tối đa): `nemotron:free` 7,0 s (829 token, phần lớn là suy luận), `qwen3.7-flash` 12,9 s, `deepseek-v4.1-flash` 3,2 s, `gpt-4.1-nano` 2,2 s, `mistral-small-3.2` 1,8 s (trả lời quá ngắn).
- JavaScript dashboard (`ai-tools-dashboard.blade.php`) không có giới hạn chờ và chỉ hiện biểu tượng đang gõ.

## Việc cần làm

- [x] Chuỗi free mới: `nemotron-3.5-lightning:free` → `deepseek/deepseek-v4.1-flash` → `openai/gpt-4.1-nano`; giới hạn thời gian riêng cho model `:free` (20 giây).
- [x] `AI_CHAT_MAX_TOKENS` mặc định 1024.
- [x] Ghi lỗi của các lần thử model thất bại vào `ai_tool_histories.metadata` (kể cả khi model sau trả lời được).
- [x] Dashboard: hiện "AI đang trả lời, có thể mất tới 30 giây"; giới hạn chờ 100 giây với thông báo lỗi rõ ràng.
- [x] Thử lại qua HTTP thật và trên giao diện.

## Tiêu chí nghiệm thu

- [x] Chat gói free trả lời dưới 15 giây trong 5 lần thử liên tiếp.
- [x] Lịch sử ghi lý do khi một model trong chuỗi lỗi.
- [x] Giao diện hiển thị trạng thái chờ và lỗi quá thời gian.

## Kết quả (03/12/2026, commit `c68fb10`)

**Nguyên nhân thật** (thấy được nhờ ghi lỗi từng lần thử): model có suy luận (`nemotron-3.5-lightning:free`, `deepseek-v4.1-flash`) dùng hết `max_tokens` cho phần suy nghĩ và trả câu trả lời rỗng (`finish_reason=length`), nên yêu cầu phải đi hết chuỗi.

Đo một câu hỏi, 1024 token tối đa:
| Cài đặt `reasoning` | nemotron free | deepseek-v4.1-flash |
|---|---|---|
| `effort: low` (cũ) | 22,9 s, **rỗng** | 9,4 s, **rỗng** |
| `effort: minimal` | 7,6 s, 401 ký tự | 7,8 s, rỗng |
| `max_tokens: 200` | 30,8 s, đủ | 3,4 s, 205 ký tự |
| **`enabled: false`** (mới) | **7,3 s, 2.937 ký tự** | **6,5 s, 2.161 ký tự** |

**Đã sửa**
- Mặc định `reasoning.enabled = false` (`OPENROUTER_REASONING_EFFORT=off`; vẫn chọn được `minimal`, `low`, `medium`, `high`).
- Chuỗi free: `nemotron-3.5-lightning:free` → `deepseek/deepseek-v4.1-flash` → `openai/gpt-4.1-nano`. Bỏ `gemma-4-31b-it:free` (luôn bị chặn bởi Privacy) và `qwen3.7-flash` (chậm). Chuỗi basic, pro điều chỉnh dự phòng tương tự.
- Model `:free` hết thời gian sau 20 giây (`OPENROUTER_FREE_TIMEOUT`), không phải 90 giây.
- Chat `max_tokens` 1536.
- Lỗi các lần thử thất bại ghi vào `ai_tool_histories.metadata.attempt_errors`, kể cả khi model sau trả lời được.
- Dashboard: dòng "AI đang trả lời, có thể mất tới 30 giây. Vui lòng không tải lại trang." khi chờ; giới hạn chờ 100 giây kèm thông báo "AI trả lời quá lâu. Lượt dùng của bạn không bị trừ".

**Kiểm chứng qua https://lamgame.vn** (token tạm của khách #21, đã dọn sau đó):
| Lần | Thời gian | Model | Độ dài |
|---|---|---|---|
| 1 | 8,8 s | nemotron free | 3.369 ký tự |
| 2 | 12,7 s | nemotron free | 4.635 ký tự |
| 3 | 10,8 s | nemotron free | 4.824 ký tự |
| 4 | 11,8 s | nemotron free | 4.216 ký tự |
| 5 | 7,8 s | nemotron free | 3.071 ký tự |
Concept: 15,9 giây, 1.745 token. Không lần nào phải chuyển model. Chi phí cả đợt thử (gồm các lần trước khi sửa): 0,0009 USD.

**Còn lại:** chưa có streaming (người dùng vẫn chờ 8-13 giây mới thấy chữ đầu tiên). Nếu muốn trải nghiệm như ChatGPT, cần làm driver `direct` cho `/api/v1/ai-chat/stream` (SSE) và sửa JS dashboard.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
