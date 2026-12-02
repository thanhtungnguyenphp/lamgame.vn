# T-010: Gọn scheduler: bỏ `inspire`, giảm tần suất thể thao và xổ số

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P2 |
| Team gợi ý | Backend |
| Ước lượng | 1 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Giảm tải máy chủ và số lần gọi API bên ngoài mà không mất tính năng.

## Bối cảnh và bằng chứng

- `inspire` chạy mỗi giờ (lệnh mẫu của Laravel, không có tác dụng).
- `sport:sync-live` chạy mỗi 30 giây (bootstrap/app.php dòng 162) trong khi bảng `sport_matches` chỉ có 35 trận. Nguồn API-Football có giới hạn gọi và đã trả lỗi 500 ở lần `sync-standings` gần nhất.
- `lottery:scrape` chạy 3 lần (3 miền) mỗi 5 phút cả ngày, dù kết quả chỉ ra theo giờ quay cố định.
- `scheduler.log` từng tăng lên 15 MB; nay đã có logrotate nhưng nên giảm lượng ghi.

## Việc cần làm

- [ ] Xóa lệnh mẫu `inspire` và lịch `->hourly()` của nó trong `routes/console.php` (dòng 6 trở đi).
- [ ] `sport:sync-live`: chỉ chạy khi có trận có `status` đang diễn ra hoặc sắp bắt đầu trong 30 phút (kiểm tra bằng một truy vấn nhanh trong `when()`), ngoài ra bỏ qua.
- [ ] `lottery:scrape`: chỉ chạy trong khung giờ quay của từng miền (ví dụ miền Nam khoảng 16:15-16:45) và nghỉ ngoài khung; giữ lệnh `--region=all --force` lúc 20:00 như hiện tại.
- [ ] Đo số request ra API bên ngoài trước và sau, ghi vào PR.

## Tiêu chí nghiệm thu

- [ ] Số lần gọi API-Football mỗi ngày giảm rõ rệt (ghi số cụ thể).
- [ ] Kết quả xổ số và tỷ số trực tiếp vẫn hiển thị đúng giờ trong 3 ngày theo dõi.

## Rủi ro và lưu ý

- Khung giờ quay có thể thay đổi. Cho phép cấu hình bằng `config`/`.env`, không hard-code.

## Tham chiếu trong repo

- `bootstrap/app.php dòng 93-175`
- `routes/console.php`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
