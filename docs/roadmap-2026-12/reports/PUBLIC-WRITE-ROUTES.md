# Route API ghi dữ liệu không có middleware xác thực

Kết quả rà soát của task T-001, ngày 02/12/2026, sau khi đã vá `DELETE /api/banners/{id}`.

Phương pháp: `php artisan route:list --json`, lọc các route bắt đầu bằng `api` có phương thức POST, PUT, PATCH, DELETE và **không** có middleware `ApiKeyAuth`, `Authenticate`, `FirebaseAuth`, `SharingFirebaseAuth`, `CheckEmployer`, `CheckSeller` hay `customer`. Còn **40 route**. Cột "Throttle" lấy từ middleware khai báo trên route.

## Phát hiện chung

**Không có giới hạn tốc độ mặc định cho nhóm `api`.** `app/Http/Kernel.php` khai báo `throttle:api` trong nhóm `api`, nhưng dự án dùng cấu hình Laravel 11 ở `bootstrap/app.php` nên file này không có hiệu lực. Kiểm tra thực tế: 70 request liên tiếp tới `GET /api/v1/forum/categories` đều trả 200, và 25 lần `POST /api/auth/login` sai mật khẩu liên tiếp đều trả 401, không có 429. Mọi route có cột Throttle là `-` **không bị giới hạn tốc độ**. Hệ quả: đăng nhập, đăng ký, quên mật khẩu có thể bị dò mật khẩu hoặc spam. Xử lý ở T-003.

**Cập nhật 02/12/2026 (T-003, commit `1bd5558`):** đã thêm giới hạn tốc độ theo IP cho nhóm Tài khoản, Nội dung do người dùng gửi và `api/licenses/verify` bằng middleware `GuardAuthAbuse`. Giỏ hàng, thanh toán và webhook vẫn chưa có giới hạn riêng.

## Kết luận từng nhóm

| Nhóm | Route | Throttle | Kết luận | Việc cần làm |
|---|---|---|---|---|
| Đã vá | `DELETE api/banners/{id}` | - | **Cần bảo vệ.** Trước đây ai cũng xóa được banner và ảnh. | **Xong (T-001):** nay yêu cầu `X-Api-Key`, `authorize()` kiểm tra admin. |
| Tài khoản | `POST api/auth/login`, ~~`api/auth/register`~~ (đã tắt 02/12/2026: tạo tài khoản Administrator, xem T-003), `api/auth/forgot-password`, `api/auth/reset-password`, `api/customer/login` | - | Công khai theo thiết kế. **Thiếu throttle.** | T-003: giới hạn 5 lần mỗi phút cho đăng nhập, 5 lần mỗi giờ cho đăng ký, 3 lần mỗi giờ cho quên mật khẩu (theo IP). Cân nhắc khóa tạm theo tài khoản. |
| Giỏ hàng và thanh toán | `api/checkout/cart` (POST, PUT, DELETE), `cart/coupon`, `cart/selected`, `cart/estimate-shipping-methods`, `cart/move-to-wishlist`, `checkout/onepage/{addresses,shipping-methods,payment-methods,orders}`, `compare-items` (POST, DELETE), `compare-items/all` | - | Công khai theo thiết kế (khách vãng lai, giỏ gắn với session hoặc token của khách). | Thêm throttle chung (gợi ý 60 lần mỗi phút) để chống lạm dụng. Phối hợp với T-102 và T-201. |
| Nội dung do người dùng gửi | `POST api/product/{id}/review`, `api/v1/blog/comment/store`, `api/course/register`, `api/course/status` | - | Công khai. **Thiếu throttle** và chưa rõ có chống spam không. | T-003 mở rộng: throttle (gợi ý 10 lần mỗi phút), honeypot hoặc Turnstile. Xác minh `product/{id}/review` có yêu cầu đăng nhập hay không (hiện không có middleware). |
| Đã có throttle | `POST api/contact` (10/phút), `api/v1/hire-request` (3 mỗi 60 phút) | Có | Đạt. | Không. |
| Theo dõi banner | `POST api/banners/{id}/track-click`, `track-impression` | 60/phút | Công khai theo thiết kế (đếm click và hiển thị). | Chấp nhận. Số liệu có thể bị làm sai lệch, không dùng để tính tiền quảng cáo nếu chưa lọc bot. |
| Game | `POST api/games/rooms`, `rooms/{code}/join`, `/move`, `/rematch`, `api/games/{gameKey}/leaderboard` | 60/phút | Công khai theo thiết kế. | Chấp nhận. `leaderboard` không xác thực nên điểm có thể bị gian lận. Ghi nhận rủi ro. |
| License | `POST api/licenses/verify` | - | Công khai theo thiết kế (phần mềm khách kiểm tra license). **Thiếu throttle**, có thể bị dò mã license. | Thêm throttle (30 lần mỗi phút theo IP) và không trả thông tin phân biệt "mã không tồn tại" và "mã hết hạn" nếu chưa cần. |
| Webhook | `POST api/v1/subscription/webhook` (PayPal), `api/webhooks/lemonsqueezy` | - | Đạt: PayPal gọi API verify chữ ký, LemonSqueezy kiểm tra `hash_hmac`. | Nên thêm throttle rộng (ví dụ 300 lần mỗi phút) để chống flood. |
| Ứng dụng di động | `POST api/v1/user/tickets`, `DELETE api/v1/user/tickets/{ticketId}`, `POST api/v1/lottery/check` | 30/phút, 30/phút, 60 và 30/phút | Công khai: định danh theo `fcm_token` của thiết bị. `destroy` và `show` không kiểm tra chủ sở hữu, `ticket_id` là chuỗi ngẫu nhiên 10 ký tự. | Rủi ro thấp. Cải thiện: yêu cầu `fcm_token` khi xóa và so khớp. |
| Việc làm | `POST api/v2/jobs/{id}/apply` | 60/phút và 5 mỗi 60 phút | Công khai (ứng viên khách). | Sẽ đóng băng ở T-101. |

## Việc còn lại sinh ra từ rà soát này

1. T-003: thêm throttle cho nhóm Tài khoản và nhóm Nội dung do người dùng gửi.
2. Thêm throttle cho `api/licenses/verify` và nhóm webhook (có thể gộp vào T-003 hoặc T-201).
3. Cân nhắc đặt throttle mặc định cho cả nhóm `api` trong `bootstrap/app.php` (`$middleware->throttleApi()` hoặc `ThrottleRequests:api` cho nhóm), sau khi kiểm thử tác động tới app mobile và các công cụ quản trị đang gọi nhiều.
4. Dọn các route debug công khai dạng closure `GET /test-banner-admin` và `GET /debug-banner-list` (`packages/LamGame/Banner/src/Routes/admin.php`). Chúng cũng làm `route:cache` lỗi (T-006).
