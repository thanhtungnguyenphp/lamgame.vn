# T-101: Đóng băng Việc làm và Forum trong 1 tháng

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Backend + Product |
| Ước lượng | 1 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Xong (03/12/2026): không làm việc kỹ thuật |
| Người nhận | Chủ dự án |

## Quyết định (03/12/2026)

Chủ dự án: "T-101 không cần làm gì. Đóng băng là tạm không cần phát triển chức năng này."

Vì vậy Việc làm và Forum vẫn chạy như hiện tại: menu, form, scheduler, sitemap đều giữ nguyên. Chỉ ngừng làm tính năng mới cho hai mảng này trong thời gian đóng băng. Danh sách việc bên dưới là phương án kỹ thuật ban đầu, **không thực hiện**; giữ lại để tham khảo nếu sau này cần tắt hẳn.

## Mục tiêu

Dồn công sức và tài nguyên máy chủ cho marketplace và AI subscription. Dữ liệu và URL cũ được giữ nguyên để không mất SEO.

## Bối cảnh và bằng chứng

- Việc làm: 86 tin, 0 lượt ứng tuyển. Forum: 129 bài, 37 bình luận.
- Các tác vụ đang chạy cho hai mảng này: `forum:calculate-hot-scores` (mỗi giờ, bootstrap/app.php dòng 95), `google:push-index --type=jobs --limit=20` (mỗi 6 giờ, dòng 104) và lệnh crawler `job:crawl` (chạy tay hoặc theo job `CrawlJobSource`).
- Quyết định của chủ dự án (02/12/2026): đóng băng 1 tháng, sau đó đánh giá lại.

## Việc cần làm

- [ ] Thêm cờ cấu hình `FREEZE_JOBS_FORUM=true` (`config/features.php`) để có thể bật lại bằng một dòng.
- [ ] Khi cờ bật: không đăng ký trong scheduler các lệnh `forum:calculate-hot-scores`, `google:push-index --type=jobs`, `job:crawl`.
- [ ] Ẩn mục Việc làm và Forum khỏi menu chính và khối nổi bật trang chủ. Vẫn truy cập được bằng URL.
- [ ] Trang đăng bài forum và nộp hồ sơ hiển thị thông báo 'đang tạm dừng' thay vì form, để không phát sinh spam.
- [ ] Giữ nguyên route, nội dung và sitemap. Không thêm `noindex`.
- [ ] Ghi ngày xem xét lại (hiện đề xuất 02/01/2027) vào `PROJECT_STATUS.md`.

## Tiêu chí nghiệm thu

- [ ] Cờ bật: `php artisan schedule:list` không còn 3 tác vụ trên.
- [ ] Các URL `/forum`, `/viec-lam-game` vẫn trả 200 và vẫn nằm trong sitemap.
- [ ] Tắt cờ thì mọi thứ trở lại như trước (kiểm tra thủ công).

## Rủi ro và lưu ý

- Một số tính năng khác (thông báo, Google push-index cho blog) có thể dùng chung lệnh. Kiểm tra từng lệnh trước khi tắt.

## Tham chiếu trong repo

- `bootstrap/app.php`
- `app/Console/Commands/`
- `resources/views/lamgame/ (menu, trang chủ)`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
