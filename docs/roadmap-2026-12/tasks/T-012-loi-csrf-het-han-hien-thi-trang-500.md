# T-012: Lỗi CSRF hết hạn hiển thị trang 500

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

Khi CSRF token thiếu hoặc hết hạn, người dùng thấy thông báo rõ ràng và có thể gửi lại form, thay vì trang lỗi 500.

## Bối cảnh và bằng chứng

- Phát hiện trong T-006 (02/12/2026). `POST /auth/login`, `/auth/register`, `/customer/login` không có `_token` hoặc với token hết hạn đều trả **HTTP 500** cùng trang lỗi.
- Laravel báo lỗi này là `TokenMismatchException`, chuyển thành `HttpException` mã 419. Handler `packages/Webkul/Core/src/Exceptions/Handler.php` (dòng 60) chỉ giữ các mã `401, 403, 404, 410, 503`, mọi mã khác thành 500.
- Session sống 120 phút (`SESSION_LIFETIME=120`). Người dùng để trang đăng nhập, đăng ký, thanh toán hoặc form bất kỳ mở lâu hơn thì gửi đi sẽ gặp trang 500.
- Mỗi lần như vậy cũng bị tính là lỗi 5xx trong log nginx, làm nhiễu giám sát.

## Việc cần làm

- [x] Với request web (không phải JSON): chuyển hướng về trang trước, giữ lại dữ liệu đã nhập (trừ mật khẩu và token), hiển thị thông báo "Phiên làm việc đã hết hạn. Vui lòng gửi lại biểu mẫu."
- [x] Với request JSON hoặc API: trả HTTP 419 kèm thông báo JSON.
- [x] Không thay đổi cách xử lý các mã lỗi khác.
- [x] Kiểm chứng trên các form chính: `auth/login`, `auth/register`, `customer/login`, `customer/register`.

## Tiêu chí nghiệm thu

- [x] POST thiếu hoặc sai `_token` trả 302 về trang trước (web) hoặc 419 (JSON), không còn 500.
- [x] Thông báo hiển thị trên form và dữ liệu đã nhập được giữ lại (trừ mật khẩu).
- [x] Các form gửi hợp lệ hoạt động như trước.

## Kết quả (02/12/2026)

- `packages/Webkul/Core/src/Exceptions/Handler.php`: trong `renderable` cho `HttpException`, mã 419 được xử lý riêng bằng `renderCsrfExpired()` trước bước quy về 500. Request web chuyển hướng về trang trước với dữ liệu đã nhập (bỏ `_token`, `form_token`, các trường mật khẩu, `cf-turnstile-response`, không flash file), lỗi gắn vào trường `email` và flash `error`. Request JSON trả 419 với `message`.
- Kiểm chứng trên site: `auth/login`, `auth/register`, `customer/login`, `customer/register` gửi không có token hoặc token hết hạn đều trả 302 về form; thông báo hiển thị; email được giữ, mật khẩu không. JSON trả 419. Các mã 401, 404, 410 và chuyển hướng admin không đổi. `scripts/smoke-check.sh` đạt.
- Lưu ý: form không có trường `email` vẫn được chuyển về và giữ dữ liệu, nhưng thông báo chỉ hiện nếu view hiển thị `session('error')` hoặc lỗi chung.
- Ngoài phạm vi: mã 429 (khi middleware `throttle` của Laravel chặn một route web) vẫn hiển thị thành 500. `GuardAuthAbuse` (T-003) tự trả phản hồi nên không bị ảnh hưởng.

## Tham chiếu trong repo

- `packages/Webkul/Core/src/Exceptions/Handler.php`
- `app/Http/Middleware/VerifyCsrfToken.php`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
