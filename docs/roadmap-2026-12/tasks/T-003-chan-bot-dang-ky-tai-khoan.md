# T-003: Chặn bot đăng ký tài khoản

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P0 |
| Team gợi ý | Backend + Frontend |
| Ước lượng | 2 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Đang làm (bắt đầu 02/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Số đăng ký chưa xác minh giảm xuống dưới 1 mỗi ngày mà người dùng thật vẫn đăng ký được.

## Bối cảnh và bằng chứng

- Bảng `customers` có 165 tài khoản. Trước 16/11/2026 khoảng 4 đăng ký mỗi tuần, gần 100% xác minh email. Từ 16/11 là 5-7 mỗi ngày (tuần 47: 39, tuần 48: 43, chỉ 4 và 7 trong đó xác minh), nhiều địa chỉ `yahoo`, `icloud`, `charter.net`. Nhiều khả năng là bot.
- Có 4 điểm đăng ký: `POST auth/register` (CustomerAuthController@register), `POST customer/register` (Bagisto RegistrationController@store), `POST api/auth/register` (AuthController@register), `POST employer/register` (EmployerController@register). Chưa biết bot đi qua điểm nào.
- Xác minh email dùng cột `customers.is_verified` với 2 route: `auth/verify/{id}/{hash}` và `customer/verify-account/{token}`.
- **Phát hiện ở T-001 (02/12/2026):** nhóm `api` không có giới hạn tốc độ mặc định. 25 lần `POST /api/auth/login` sai mật khẩu liên tiếp đều trả 401, không có 429. Các route `api/auth/*`, `api/customer/login`, `api/product/{id}/review`, `api/v1/blog/comment/store`, `api/course/*` và `api/licenses/verify` không có throttle. Xem `reports/PUBLIC-WRITE-ROUTES.md`.
- Forum có `ForumHoneypot` middleware nhưng các form đăng ký chưa có Turnstile hay captcha.

## Việc cần làm

- [ ] Xác định điểm bị tấn công: phân tích log nginx (`docker logs lg-web | grep 'POST /.*register'`) hoặc Cloudflare Security Analytics. Ghi kết quả vào PR.
- [ ] Thêm Cloudflare Turnstile cho cả 4 form, kiểm tra token ở phía server (request validation), lưu secret trong `.env`, không commit.
- [ ] Chặn hành động quan trọng khi `is_verified = 0`: mua hàng, chạy AI Tools, đăng bài forum, nộp hồ sơ.
- [ ] Thêm rate limit đăng ký, gợi ý 5 lần mỗi giờ mỗi IP. Mở rộng cho đăng nhập (5 lần mỗi phút), quên mật khẩu (3 lần mỗi giờ), review, comment blog, `course/*` (10 lần mỗi phút) và `licenses/verify` (30 lần mỗi phút).
- [ ] Dọn dữ liệu: backup bảng `customers`, chạy câu SELECT thử để liệt kê tài khoản `is_verified = 0`, `created_at` cũ hơn 7 ngày và không có đơn, subscription, bài forum hay hồ sơ. Duyệt danh sách rồi mới xóa.
- [ ] Bật Cloudflare Bot Fight Mode và một WAF rule cho các đường dẫn `*register*` nếu cần.

## Tiêu chí nghiệm thu

- [ ] Trong 7 ngày liên tiếp, số tài khoản mới chưa xác minh dưới 1 mỗi ngày.
- [ ] Đăng ký thật (email thật, Turnstile qua) hoàn tất và nhận được email xác minh ở cả 4 điểm.
- [ ] Tài khoản bot cũ đã được dọn, có file backup và danh sách xóa lưu lại.

## Rủi ro và lưu ý

- Xóa nhầm người thật. Dùng điều kiện chặt, xem danh sách trước, backup trước.
- Turnstile cần chạy được trên app mobile gọi `api/auth/register`. Với endpoint API, dùng giải pháp khác (key ứng dụng hoặc rate limit chặt hơn).

## Tham chiếu trong repo

- `app/Http/Controllers/Auth/CustomerAuthController.php`
- `app/Http/Middleware/ForumHoneypot.php`
- `routes/web.php`
- `routes/api.php`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
