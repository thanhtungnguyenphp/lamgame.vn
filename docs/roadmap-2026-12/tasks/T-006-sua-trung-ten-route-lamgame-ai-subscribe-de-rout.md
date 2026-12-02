# T-006: Sửa trùng tên route `lamgame.ai-subscribe` để `route:cache` chạy được

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P1 |
| Team gợi ý | Backend |
| Ước lượng | 0,5 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Đang làm (bắt đầu 02/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

`php artisan route:cache` chạy thành công và deploy không còn lỗi ở bước này.

## Bối cảnh và bằng chứng

- Hai route cùng URL `ai-tools/subscribe` và cùng tên `lamgame.ai-subscribe`: `routes/web.php:66` (POST, middleware `customer`) và `packages/Webkul/Shop/src/Routes/store-front-routes.php:65` (`match(['get','post'])`).
- `php artisan route:cache` báo 'Another route has already been assigned name [lamgame.ai-subscribe]'. Workflow `deploy.yml` chạy bước này nên deploy luôn lỗi ở đó (các bước sau vẫn chạy).
- **Phát hiện ở T-001 (02/12/2026):** ngoài trùng tên route còn có hai route công khai dạng closure `GET /test-banner-admin` và `GET /debug-banner-list` trong `packages/LamGame/Banner/src/Routes/admin.php`. `route:cache` không serialize được closure, nên sau khi sửa trùng tên vẫn sẽ lỗi ở đây. Cần xóa hoặc chuyển sang controller (đây là route debug, nên xóa).
- `app/Http/Middleware/InjectSiteMetrics.php:37` redirect theo tên route này nên không được đổi tên mà quên cập nhật.

## Việc cần làm

- [ ] Tìm toàn bộ route dạng closure: `php artisan route:list --json` lọc `action == "Closure"`; xóa các route debug (`/test-banner-admin`, `/debug-banner-list`), chuyển các route còn lại sang controller.
- [ ] Quyết định route nào là chính. Gợi ý: giữ route trong `packages/Webkul/Shop/src/Routes/store-front-routes.php` (xử lý cả GET lẫn POST) và xóa dòng trong `routes/web.php`, hoặc ngược lại, nhưng phải giữ middleware `customer` cho POST.
- [ ] Chạy `php artisan route:cache` và `php artisan route:list --path=ai-tools` để xác nhận chỉ còn một route.
- [ ] Thử luồng đăng ký gói trên trình duyệt: người chưa đăng nhập bị chuyển hướng đăng nhập, sau đó quay lại đúng trang subscribe.
- [ ] Cập nhật `deploy.yml` nếu cần để dừng deploy khi `route:cache` lỗi (xem T-206).

## Tiêu chí nghiệm thu

- [ ] `route:cache` chạy không lỗi trong container `lg-php`.
- [ ] Trang `/ai-tools/subscribe` hoạt động cho GET và POST như trước.

## Rủi ro và lưu ý

- Route cache làm cho các `Route::...` dùng closure lỗi. Nếu còn route closure, phải chuyển sang controller.

## Tham chiếu trong repo

- `routes/web.php`
- `packages/Webkul/Shop/src/Routes/store-front-routes.php`
- `app/Http/Middleware/InjectSiteMetrics.php`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
