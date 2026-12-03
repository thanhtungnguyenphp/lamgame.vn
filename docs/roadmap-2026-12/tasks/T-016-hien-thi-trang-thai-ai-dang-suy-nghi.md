# T-016: Hiển thị trạng thái "AI đang suy nghĩ" trong chat

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Frontend |
| Ước lượng | 0,5 người-ngày (ước lượng thô) |
| Phụ thuộc | T-015 |
| Trạng thái | Xong (03/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Khi gửi câu hỏi, người dùng thấy ngay AI đang xử lý và đã chờ bao lâu, nên không hiểu nhầm là AI không chạy.

## Bối cảnh và bằng chứng

- 03/12/2026, chủ dự án: AI đã chạy nhưng thiếu trạng thái "thinking", gây hiểu nhầm là chưa chạy.
- `resources/views/lamgame/pages/ai-tools-dashboard.blade.php`: CSS `.ai-typing{...;display:none}`, JavaScript bật chỉ báo bằng `typingEl.style.display = ''`. Gán chuỗi rỗng chỉ xóa style inline nên CSS `display:none` vẫn áp dụng: **chỉ báo chưa bao giờ hiện**, kể cả dòng thông báo thêm ở T-015.
- Câu trả lời mất khoảng 8-16 giây (T-015), không có streaming.

## Việc cần làm

- [x] Sửa cách bật chỉ báo để nó hiển thị thật.
- [x] Chỉ báo dạng tin nhắn của AI: "AI đang suy nghĩ... N giây", đổi lời nhắn sau 15 giây.
- [x] Khóa ô nhập và nút gửi khi đang chờ; nút gửi đổi trạng thái.
- [x] Cảnh báo khi rời hoặc tải lại trang lúc đang chờ câu trả lời.
- [x] Kiểm tra cú pháp JavaScript và render trang.

## Tiêu chí nghiệm thu

- [x] Sau khi gửi, chỉ báo xuất hiện ngay và đếm giây; biến mất khi có câu trả lời hoặc lỗi.
- [x] Không gửi được câu thứ hai khi câu trước chưa xong.

## Kết quả (03/12/2026)

- CSS thêm lớp `.ai-typing.show{display:flex}`; JavaScript dùng `startTyping()` / `stopTyping()` bật tắt lớp này thay cho `style.display`.
- Dòng trạng thái (`aria-live="polite"`) đếm giây mỗi 1 giây: "AI đang suy nghĩ... N giây"; từ giây 15: "AI vẫn đang xử lý câu hỏi (N giây). Vui lòng không tải lại trang."
- Khi chờ: khóa `textarea` và nút gửi (nút chuyển màu xám theo CSS `:disabled` có sẵn); `beforeunload` cảnh báo nếu rời trang.
- Kiểm tra: `node --check` phần script đạt; render `aiToolsDashboard` cho customer 21 trong transaction rollback đạt; `view:cache`, restart `lg-php`, `smoke-check.sh` đạt.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
