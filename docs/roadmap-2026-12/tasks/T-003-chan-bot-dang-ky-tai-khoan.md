# T-003: Chặn bot đăng ký tài khoản

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P0 |
| Team gợi ý | Backend + Frontend |
| Ước lượng | 2 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Mã, dọn dữ liệu và Turnstile xong (05/12/2026). Còn: theo dõi tới 09/12/2026 |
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

- [x] Xác định điểm bị tấn công: phân tích log nginx (`docker logs lg-web | grep 'POST /.*register'`) hoặc Cloudflare Security Analytics. Ghi kết quả vào PR.
- [x] Thêm Cloudflare Turnstile cho cả 4 form, kiểm tra token ở phía server (request validation), lưu secret trong `.env`, không commit.
- [ ] (Một phần) Chặn hành động quan trọng khi `is_verified = 0`: mua hàng, chạy AI Tools, đăng bài forum, nộp hồ sơ.
- [x] Thêm rate limit đăng ký, gợi ý 5 lần mỗi giờ mỗi IP. Mở rộng cho đăng nhập (5 lần mỗi phút), quên mật khẩu (3 lần mỗi giờ), review, comment blog, `course/*` (10 lần mỗi phút) và `licenses/verify` (30 lần mỗi phút).
- [x] Dọn dữ liệu: backup bảng `customers`, chạy câu SELECT thử để liệt kê tài khoản `is_verified = 0`, `created_at` cũ hơn 7 ngày và không có đơn, subscription, bài forum hay hồ sơ. Duyệt danh sách rồi mới xóa.
- [ ] (Chủ dự án) Bật Cloudflare Bot Fight Mode và một WAF rule cho các đường dẫn `*register*` nếu cần.

## Tiêu chí nghiệm thu

- [ ] Trong 7 ngày liên tiếp, số tài khoản mới chưa xác minh dưới 1 mỗi ngày.
- [ ] Đăng ký thật (email thật, Turnstile qua) hoàn tất và nhận được email xác minh ở cả 4 điểm.
- [ ] Tài khoản bot cũ đã được dọn, có file backup và danh sách xóa lưu lại.

## Kết quả (02/12/2026)

### Bot đi vào từ đâu
Mọi tài khoản bot đều có `is_verified = 0` và `status = 0`, đúng với `CustomerAuthController@register`, tức `POST /auth/register`. Đường Bagisto `POST /customer/register` đặt `is_verified` từ cấu hình (xem dưới) nên không tạo ra kiểu tài khoản này. Dấu hiệu bot: họ và tên đều là chuỗi chữ thường ngẫu nhiên từ 10 ký tự (ví dụ `mqhoxwxzjx myzuenfqmx`), email `gmail`, `yahoo`, `icloud` và một số domain lạ, rải đều mọi giờ trong ngày.

### Đã triển khai (commit `1bd5558`)
| Lớp | Chi tiết |
|---|---|
| Giới hạn tốc độ | Middleware `App\Http\Middleware\GuardAuthAbuse` gắn vào nhóm `web` và `api`, chỉ xét POST, theo IP thật (`CF-Connecting-IP`). Đăng ký 8 lần/giờ; đăng nhập 20 lần/phút và 5 lần/phút cho cùng IP và email; quên/đặt lại mật khẩu 5 lần/giờ; review, comment blog, `course/*` 10 lần/phút; `licenses/verify` 30 lần/phút. API trả 429 kèm `Retry-After`. |
| Honeypot | Trường ẩn `company_url`. Bot điền vào sẽ nhận phản hồi "thành công" giả, không tạo tài khoản, không gửi email. |
| Thời gian điền form | Trường ẩn `form_token` (thời điểm render, mã hóa bằng app key). Gửi dưới 3 giây là bot (từ chối im lặng). Thiếu token hoặc quá 24 giờ thì báo "Biểu mẫu đã hết hạn" để người thật tải lại. |
| Tên ngẫu nhiên | Họ và tên đều khớp `^[a-z]{8,}$` thì từ chối im lặng. |
| Turnstile | **Đã bật 05/12/2026** (widget `lamgame-register`, chế độ Managed, hostname `lamgame.vn`). Key nằm trong `.env`, không commit. Nếu Cloudflare lỗi, form vẫn cho qua (không chặn người thật). |
| Link xác minh | Ký HMAC-SHA256 trên `id|email|expires` bằng app key và bắt buộc có hạn 24 giờ. Trước đây là `sha1(email)` (ai cũng tính được) và hạn là tùy chọn. Không người thật nào bị ảnh hưởng: chỉ 2 tài khoản bot đang chờ xác minh lúc đổi. |
| Đo lường | Mỗi lần chặn được đếm theo ngày trong cache (`auth_abuse_blocked:<lý do>:<ngày>`) và ghi vào `storage/logs/auth-guard.log` (lý do, đường dẫn, IP, domain email). |
| Dọn dữ liệu | Lệnh `php artisan customers:prune-unverified [--days=7] [--bots-only] [--force]`. Mặc định chỉ chạy thử, luôn ghi danh sách ra `storage/logs/prune-customers-*.csv`, bỏ qua tài khoản được bất kỳ bảng nào tham chiếu, `--force` đòi backup DB mới hơn 24 giờ. |

Áp dụng cho cả hai form web `auth/register` và `customer/register` (Bagisto, qua `partials/anti-bot-fields.blade.php`; script Turnstile được đẩy vào layout bằng `@push('scripts')` để chạy được trong `v-form`).

### Kiểm chứng trên site thật
Với cả hai form: honeypot, gửi quá nhanh, tên ngẫu nhiên đều bị chặn im lặng (chuyển về trang đăng nhập); thiếu `form_token` hiện thông báo "Biểu mẫu đã hết hạn..."; bài gửi hợp lệ đi qua middleware và tới bước kiểm tra dữ liệu bình thường ("Xác nhận mật khẩu không khớp."). Giới hạn đăng ký kích hoạt sau 8 lần. API đăng nhập trả 429 từ lần thứ 6 cho cùng email. Số tài khoản giữ nguyên 165 trong suốt quá trình thử. `scripts/smoke-check.sh` đạt.

### Dọn tài khoản: chờ chủ dự án duyệt
Chạy thử (`--days=7`): 56 tài khoản chưa xác minh, không tài khoản nào có dữ liệu liên quan. Trong đó **45 có tên ngẫu nhiên** (bot rõ ràng) và **11 trông như người thật hoặc tài khoản thử** (ví dụ `Nguyễn Tài`, `Bảo Gia`, `Hạo Lê` x2, `mem hehe`, `oQHnWnkU`). Đề xuất: xóa 45 tài khoản bot, giữ 11 tài khoản còn lại.

```bash
./scripts/backup-db.sh
docker exec lg-php php artisan customers:prune-unverified --bots-only          # xem lại danh sách
docker exec lg-php php artisan customers:prune-unverified --bots-only --force  # xóa
```

Các file CSV trong `storage/logs/` chứa email, chỉ dùng để duyệt; nên xóa sau khi xong.

### Phần 2 (02/12/2026)

**1. Một luồng đăng ký duy nhất (commit `3cb9269`).** `GET` và `POST /customer/register` (Bagisto `RegistrationController`) chuyển hướng về `/auth/register`, luồng của lamgame có xác minh email và chống bot. Lý do: cấu hình Bagisto `customer.settings.email.verification` chưa đặt, nên tài khoản đăng ký qua đây được xác minh ngay, không cần email. Thực tế đường này không được dùng: luồng Bagisto luôn ghi `token`, nhưng 164 trên 165 tài khoản không có `token` hay `api_token`. Tên route giữ nguyên nên các link ở header, trang giới thiệu, trang đặt hàng thành công và route cache vẫn chạy. `POST` mang theo họ, tên, email sang form mới. Thân hàm `store()` cũ giữ lại phía sau `return` để khôi phục bằng cách xóa một dòng. Kiểm chứng: link chuyển tới `/auth/register` (200), POST hợp lệ không tạo tài khoản. `scripts/smoke-check.sh` cập nhật: `/customer/register` chờ 302.

**2. Lỗ hổng nghiêm trọng: API đăng ký tạo tài khoản quản trị (commit `11890b7`).** `POST /api/auth/register` (`App\Http\Controllers\Api\AuthController@register`) công khai, không cần xác thực, nhưng tạo bản ghi **`Admin`** với `role_id = 1` (vai trò "Administrator", `permission_type = all`), `status = true`, và trả về Sanctum token. Guard Sanctum là `admin`, nên token dùng được cho 52 route API có `Authenticate:sanctum`, và tài khoản đăng nhập được trang quản trị. **Ai cũng có thể tự cấp toàn quyền quản trị.** Đã tắt: endpoint trả 403 trước khi tạo gì. Kiểm chứng bằng dữ liệu hợp lệ đầy đủ trong transaction có rollback: 403, số admin không đổi (8). Không khai thác thử trên production.

**Đã xử lý ở T-013 (02/12/2026): 4 tài khoản dưới đây đã bị xóa.** Nội dung ghi nhận ban đầu: có 4 tài khoản **Administrator** đang hoạt động dùng email yopmail (dịch vụ email dùng một lần), tạo tháng 10/2025: #8 "Test User", #12 "Nguyễn Văn Admin", #13 "tungdd", #14 "gia bao". Nhiều khả năng do dev tạo khi thử endpoint này, nhưng ai có hộp thư yopmail tương ứng (công khai) có thể đặt lại mật khẩu và đăng nhập. Đề xuất: khóa (`status = 0`) hoặc xóa, thu hồi token Sanctum của các tài khoản đó, rà lịch sử thao tác admin. Cũng nên rà 117 token Sanctum của admin đang tồn tại. Tôi chưa thay đổi tài khoản hay token nào.

### Phần 3 (02/12/2026): dọn tài khoản bot

- Backup DB trước khi xóa: `storage/app/db-backups/lamgame_20261202_171211.sql.gz`. Danh sách đã xóa (có email) lưu ngoài repo, quyền 600: `/root/lamgame-cleanup-2026-12-02/T-003/deleted-bot-customers.csv`. Các file CSV tạm trong `storage/logs/` đã xóa.
- Lệnh: `customers:prune-unverified --bots-only --days=1 --force`. Hạ ngưỡng từ 7 xuống 1 ngày vì với tài khoản tên ngẫu nhiên, tuổi tài khoản không quan trọng (thời gian chờ 7 ngày chỉ cần cho người thật chưa kịp xác minh). Danh sách được kiểm tra lại với DB trước khi chạy: 77 tài khoản, cả 77 chưa xác minh, `status = 0`, họ và tên đều là chuỗi chữ thường ngẫu nhiên, không bảng nào tham chiếu.
- **Đã xóa 77 tài khoản bot** (2 tạo tháng 05/2026, 71 tháng 11, 4 tháng 12). `customers`: 165 còn **88** (73 đã xác minh, 15 chưa xác minh: 13 trông như người thật được giữ lại, 2 bot tạo trong ngày chưa đủ 1 ngày).
- **Lưu ý khi chạy lại:** bước kiểm tra backup của lệnh không thấy file vì thư mục `storage/app/db-backups` thuộc root với quyền 700, còn container chạy bằng user `laravel`. Cách chạy: tạo backup trên host bằng `./scripts/backup-db.sh`, rồi chạy `docker exec -u root lg-php php artisan customers:prune-unverified --bots-only --days=1 --force`, sau đó xóa file CSV thuộc root trong `storage/logs/`.

### Còn lại
1. ~~Xóa tài khoản bot~~ **Xong ở phần 3** (77 tài khoản).
2. **Bật Turnstile**: tạo widget trong Cloudflare (Turnstile, thêm `lamgame.vn`), điền hai khóa vào `.env`, chạy `docker exec lg-php php artisan config:cache`. Các lớp hiện tại đủ chặn mẫu bot đang thấy; Turnstile dành cho khi bot thay đổi cách làm.
3. ~~**Đường Bagisto bỏ qua xác minh email.**~~ **Đã xử lý ở phần 2** (chuyển hướng về `/auth/register`). Nội dung cũ: Cấu hình `customer.settings.email.verification` đang `NULL`, nên `RegistrationController@store` đặt `is_verified = 1` ngay khi đăng ký qua `/customer/register` (form này được dùng ở menu header, trang giới thiệu và trang đặt hàng thành công). Bot hiện không dùng đường này, và đã có các lớp chặn ở trên, nhưng tài khoản đăng ký qua đây không cần xác minh email. Hai cách: bật cấu hình này trong admin Bagisto (Cấu hình > Khách hàng > Cài đặt > Xác minh email) rồi thử luồng email của Bagisto; hoặc đổi các link sang `auth/register` để chỉ còn một luồng đăng ký. Cần chủ dự án chọn.
4. **Cloudflare Bot Fight Mode** (dashboard Cloudflare): tùy chọn.
5. **Theo dõi 7 ngày**: số tài khoản mới chưa xác minh mỗi ngày (mục tiêu dưới 1) và số lần chặn:
   `docker exec lg-php php artisan tinker --execute='foreach (["honeypot","too_fast","random_name","no_token","expired","turnstile","rate_limit_register","rate_limit_login"] as $r) echo $r,"=",Cache::get("auth_abuse_blocked:$r:".now()->format("Y-m-d"),0),PHP_EOL;'`
6. ~~Đăng ký qua `POST /api/auth/register`~~ **Đã tắt ở phần 2** (endpoint tạo tài khoản quản trị, xem trên).

## Rủi ro và lưu ý

- Xóa nhầm người thật. Dùng điều kiện chặt, xem danh sách trước, backup trước.
- Turnstile cần chạy được trên app mobile gọi `api/auth/register`. Với endpoint API, dùng giải pháp khác (key ứng dụng hoặc rate limit chặt hơn).

## Tham chiếu trong repo

- `app/Http/Controllers/Auth/CustomerAuthController.php`
- `app/Http/Middleware/ForumHoneypot.php`
- `routes/web.php`
- `routes/api.php`
- `app/Http/Middleware/GuardAuthAbuse.php`
- `app/Console/Commands/PruneUnverifiedCustomers.php`
- `resources/views/partials/anti-bot-fields.blade.php`

## Cập nhật 05/12/2026: bật Turnstile

- Chủ dự án tạo widget trên Cloudflare. Đã thêm `TURNSTILE_SITE_KEY` và `TURNSTILE_SECRET_KEY` vào `.env` (sao lưu `.env` trước ở `/root/lamgame-cleanup-2026-12-02/env.before-turnstile-*`), rồi chạy `config:cache` và restart `lg-php`.
- Kiểm tra:
  - Cloudflare `siteverify` với token giả trả `invalid-input-response`, tức secret hợp lệ.
  - `/auth/register` hiện widget đúng Site Key và nạp `challenges.cloudflare.com/turnstile/v0/api.js`.
  - Gửi form đủ CSRF, `form_token` và honeypot nhưng không có `cf-turnstile-response` bị chặn: 302 kèm thông báo "Không xác minh được bạn là người thật", `auth-guard.log` ghi `reason: turnstile`, không tạo tài khoản.
- Log cùng ngày: 1 bot thật bị chặn bởi honeypot lúc 07:56.
- **Việc của chủ dự án:**
  - Secret Key đã được dán vào chat. Nên vào Cloudflare, chọn Turnstile, chọn widget, rồi **Rotate Secret Key**, cập nhật `TURNSTILE_SECRET_KEY` trong `.env`, chạy `docker exec lg-php php artisan config:cache` và `docker restart lg-php`.
  - Đăng ký thử 1 tài khoản bằng email thật để xác nhận người thật đi qua được và nhận email xác minh.
- **Bật thêm ở màn hình đăng nhập (05/12/2026, chủ dự án yêu cầu):**
  - Partial mới `partials/turnstile-widget.blade.php`, dùng chung cho form đăng ký (`anti-bot-fields`) và 2 form đăng nhập: `/auth/login` (`auth/login.blade.php`) và `/customer/login` (Bagisto `customers/sign-in.blade.php`).
  - `GuardAuthAbuse` kiểm tra token với `POST auth/login` và `POST customer/login`. Thiếu hoặc sai token thì báo "Không xác minh được bạn là người thật" và ghi log `turnstile_login`. Cloudflare lỗi thì vẫn cho qua.
  - API đăng nhập JSON (`api/customer/login`, popup đăng nhập ở checkout, app mobile) không hiện được widget, nên chỉ có giới hạn số lần thử như trước.
  - Kiểm tra:
    - 4 trang (`/auth/login`, `/customer/login`, `/login`, `/auth/register`) đều có widget và script.
    - Trên Chrome thật, widget vẽ được trong form (cả form Vue của Bagisto) và có ô `cf-turnstile-response`.
    - `POST` đăng nhập không có token ở cả 2 form bị chặn (302 kèm thông báo), `auth-guard.log` ghi `turnstile_login`.
- **Đóng task sau ngày 09/12/2026** nếu số tài khoản bot mới về 0 (`php artisan customers:prune-unverified --bots-only --days=1` ở chế độ xem trước).

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
