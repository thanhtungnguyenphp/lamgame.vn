# T-006: Sửa trùng tên route `lamgame.ai-subscribe` để `route:cache` chạy được

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P1 |
| Team gợi ý | Backend |
| Ước lượng | 0,5 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Xong (02/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

`php artisan route:cache` chạy thành công và deploy không còn lỗi ở bước này.

## Bối cảnh và bằng chứng

- Hai route cùng URL `ai-tools/subscribe` và cùng tên `lamgame.ai-subscribe`: `routes/web.php:66` (POST, middleware `customer`) và `packages/Webkul/Shop/src/Routes/store-front-routes.php:65` (`match(['get','post'])`).
- `php artisan route:cache` báo 'Another route has already been assigned name [lamgame.ai-subscribe]'. Workflow `deploy.yml` chạy bước này nên deploy luôn lỗi ở đó (các bước sau vẫn chạy).
- **Phát hiện ở T-001 (02/12/2026):** ngoài trùng tên route còn có hai route công khai dạng closure `GET /test-banner-admin` và `GET /debug-banner-list` trong `packages/LamGame/Banner/src/Routes/admin.php`. (Đính chính khi làm task: Laravel 11 serialize được closure, nên closure **không** làm `route:cache` lỗi. Hai route debug này vẫn nên xóa vì lý do bảo mật, xem phần Kết quả.)
- `app/Http/Middleware/InjectSiteMetrics.php:37` redirect theo tên route này nên không được đổi tên mà quên cập nhật.

## Việc cần làm

- [x] Tìm toàn bộ route dạng closure (32 route). Kết luận: không ảnh hưởng `route:cache`; không cần chuyển sang controller.
- [x] Quyết định route nào là chính. Gợi ý: giữ route trong `packages/Webkul/Shop/src/Routes/store-front-routes.php` (xử lý cả GET lẫn POST) và xóa dòng trong `routes/web.php`, hoặc ngược lại, nhưng phải giữ middleware `customer` cho POST.
- [x] Chạy `php artisan route:cache` và `php artisan route:list --path=ai-tools` để xác nhận chỉ còn một route.
- [x] Thử luồng đăng ký gói trên trình duyệt: người chưa đăng nhập bị chuyển hướng đăng nhập, sau đó quay lại đúng trang subscribe.
- [x] Cập nhật `deploy.yml` nếu cần để dừng deploy khi `route:cache` lỗi (xem T-206).

## Tiêu chí nghiệm thu

- [x] `route:cache` chạy không lỗi trong container `lg-php`.
- [x] Trang `/ai-tools/subscribe` hoạt động cho GET và POST như trước.

## Kết quả (02/12/2026)

**Nguyên nhân thật: ba nhóm tên route trùng** (không phải một), tìm bằng cách duyệt toàn bộ route:
| Tên | Các route trùng | Sửa |
|---|---|---|
| `lamgame.ai-subscribe` | `GET|POST ai-tools/subscribe` (package) và `POST ai-tools/subscribe` (`routes/web.php`) | Route POST trong `routes/web.php` đổi tên thành `lamgame.ai-subscribe.store` |
| `api.sharing.` | 12 route trong `routes/api/sharing.php` chỉ có tiền tố nhóm `api.sharing.` | Đặt tên riêng: `api.sharing.me`, `recipients.resolve`, `shares.index`, `shares.store`, `shares.show`, `shares.accept`, `shares.decline`, `shares.cancel`, `devices.put`, `devices.delete`, `blocks.put`, `reports.store` |
| `auth.` | `POST auth/login`, `POST auth/register`, `POST auth/forgot-password` không có tên | `auth.login.submit`, `auth.register.submit`, `auth.forgot-password.submit` |

**Phát hiện khi bật cache: khớp route khác nhau.** Không có cache, Laravel lấy route khai báo **sau cùng** cho mỗi phương thức; bộ khớp đã biên dịch của route cache lấy route khai báo **đầu tiên**. Khác biệt chỉ xảy ra khi một route nhiều phương thức chồng lên route một phương thức cùng URL. Duyệt toàn bộ `method + uri`: có đúng 1 chỗ, `POST /ai-tools/subscribe` (có cache sẽ khớp route package với middleware `shop` thay vì route `routes/web.php` với middleware `customer`). Sửa: route trong package chỉ còn GET. Sau đó so sánh lại: **0 chỗ khác nhau**.

**Không đổi hành vi:** URL, phương thức và middleware giữ nguyên; `route('lamgame.ai-subscribe')` vẫn sinh `/ai-tools/subscribe`; `auth.login`, `auth.register` (tên GET mà form dùng làm `action`) không đổi.

**Kiểm chứng với route cache đang bật trên production:** `php artisan route:cache` chạy thành công (`bootstrap/cache/routes-v7.php`). `scripts/smoke-check.sh` đạt; `ai-tools/subscribe` GET chuyển hướng đăng nhập như trước, POST khi chưa đăng nhập chuyển hướng tới `/customer/login`; các form `auth/*`, `customer/*`, API sharing (401 khi không xác thực), trang domino, `index.php` redirect, admin đều cho kết quả như trước; chống bot T-003 vẫn hoạt động. Không có lỗi mới trong log Laravel.

**Quan trọng cho mọi người sửa route từ nay:** route cache đang bật trên production. Sau khi sửa bất kỳ file route nào phải chạy `docker exec lg-php php artisan route:cache` (hoặc `route:clear`), nếu không thay đổi không có hiệu lực. `deploy.yml` và `runbooks/MANUAL-BUILD.md` đều đã có bước này.

**Phát hiện thêm (chưa sửa, ngoài phạm vi task):**
1. **Lỗi CSRF hiển thị thành 500.** Thiếu hoặc hết hạn CSRF token (419) thì `packages/Webkul/Core/src/Exceptions/Handler.php` (dòng 60) đổi thành 500 vì chỉ giữ `401, 403, 404, 410, 503`. Người dùng để form mở quá 120 phút sẽ thấy trang lỗi 500. Sửa: thêm `419` (và `429`) vào danh sách, kèm thông báo "Phiên làm việc hết hạn, vui lòng tải lại trang". Đề xuất gộp vào T-201 hoặc làm riêng (khoảng 0,5 ngày).
2. **Route debug công khai:** `GET /test-banner-admin` và `GET /debug-banner-list` (`packages/LamGame/Banner/src/Routes/admin.php`) không có middleware; nên xóa (gộp vào T-001 hoặc T-210).
3. **Route domino khai báo hai lần** (thay đổi chưa commit trong working tree): `page/chinh-sach-bao-mat-domino-club` và `page/dieu-khoan-su-dung-domino-club` có ở cả `routes/web.php` (`legal.domino-*-vi`) và `store-front-routes.php` (`legal.domino-*-page`). Không lỗi (cùng view), nhưng nên giữ một nơi trước khi commit.

## Rủi ro và lưu ý

- Route cache làm cho các `Route::...` dùng closure lỗi. Nếu còn route closure, phải chuyển sang controller.

## Tham chiếu trong repo

- `routes/web.php`
- `packages/Webkul/Shop/src/Routes/store-front-routes.php`
- `app/Http/Middleware/InjectSiteMetrics.php`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
