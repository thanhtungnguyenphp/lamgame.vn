# T-207: Tinh gọn hạ tầng và kế hoạch công suất

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 2 (tuần 6-14): Nâng nền tảng và giảm nợ kỹ thuật |
| Ưu tiên | P2 |
| Team gợi ý | DevOps |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Giảm thành phần không dùng và biết rõ khi nào cần nâng cấp máy chủ.

## Bối cảnh và bằng chứng

- Máy chủ dùng chung 2 CPU, 7,9 GB RAM với nhiều dự án khác; swap đang dùng khoảng 3,9 GB trên 4,9 GB; ổ `/` 73% và `/mnt/data` 78% (02/12/2026).
- Container có thể không dùng: `lg-soketi` (phát sự kiện nhưng không client nào nghe; `window.Echo` bị comment, `/broadcasting/auth` trả 500), `lg-meili` (`SCOUT_DRIVER=database`), `lg-mailpit` (mail thật qua SMTP2GO).
- Phụ thuộc Composer có thể thừa: `laravel/octane` (chạy php-fpm), `elasticsearch/elasticsearch` (không có Elasticsearch).
- Host dùng PHP 8.2 còn container dùng 8.3, dễ nhầm khi chạy artisan ngoài container.

## Việc cần làm

- [ ] Xác nhận với đội mobile rằng không có client nào kết nối `lg-soketi`. Nếu không có, tắt `lg-soketi` và đặt `BROADCAST_CONNECTION=log` hoặc `null`; ngược lại, thiết kế lại cách phơi bày qua `wss://` có xác thực và sửa `/broadcasting/auth`.
- [ ] Quyết định tìm kiếm: dùng Meilisearch thật (đặt `SCOUT_DRIVER=meilisearch` và index lại) hoặc bỏ container.
- [ ] Bỏ `lg-mailpit` khỏi compose production (giữ cho dev bằng profile).
- [ ] Gỡ composer: `laravel/octane`, `elasticsearch/elasticsearch` nếu xác nhận không dùng.
- [ ] Quy định chỉ chạy artisan trong container (`docker exec lg-php php artisan ...`), ghi vào README.
- [ ] Lập kế hoạch công suất: đo CPU, RAM, swap theo ngày trong 2 tuần; đề xuất tách lamgame sang máy riêng nếu tiếp tục thiếu RAM.

## Tiêu chí nghiệm thu

- [ ] Còn lại chỉ các container cần thiết; RAM trống tăng và swap giảm (ghi số trước/sau).
- [ ] Có biểu đồ tài nguyên và khuyến nghị nâng cấp bằng số liệu.

## Rủi ro và lưu ý

- Tắt Soketi có thể ảnh hưởng ứng dụng mobile chưa được biết đến. Hỏi trước.

## Tham chiếu trong repo

- `docker-compose.yml`
- `config/broadcasting.php`
- `composer.json`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
