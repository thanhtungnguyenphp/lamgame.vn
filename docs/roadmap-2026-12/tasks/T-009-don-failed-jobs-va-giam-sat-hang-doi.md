# T-009: Dọn `failed_jobs` và giám sát hàng đợi

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P2 |
| Team gợi ý | Backend |
| Ước lượng | 0,5 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Bảng `failed_jobs` sạch và có cảnh báo khi số job lỗi tăng.

## Bối cảnh và bằng chứng

- Có 6.516 job `App\Jobs\ProcessSharingOutbox` lỗi `MaxAttemptsExceededException` từ 30/10 đến 07/11/2026. Nguyên nhân đã được sửa trong commit 'fix(sharing): stop push spam...'.
- Hiện hàng đợi `default` trống (0 job chờ).

## Việc cần làm

- [ ] Lưu mẫu vài dòng lỗi vào PR rồi chạy `php artisan queue:prune-failed --hours=168` hoặc `queue:flush`.
- [ ] Thêm `queue:prune-failed --hours=168` vào scheduler.
- [ ] Thêm cảnh báo (Sentry hoặc email) khi `failed_jobs` tăng quá 20 dòng trong 1 giờ hoặc `queue:monitor default` báo quá ngưỡng.
- [ ] Xác nhận `ProcessSharingOutbox` hiện không còn lỗi mới sau 24 giờ.

## Tiêu chí nghiệm thu

- [ ] `failed_jobs` chỉ còn dưới 50 dòng.
- [ ] Có cảnh báo hoạt động (thử bằng một job cố ý lỗi).

## Tham chiếu trong repo

- `app/Jobs/ProcessSharingOutbox.php`
- `bootstrap/app.php`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
