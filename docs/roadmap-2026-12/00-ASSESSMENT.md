# Đánh giá hiện trạng lamgame.vn

Ngày: 02/12/2026. Phương pháp: đọc code và cấu hình trong repo, truy vấn DB production chỉ đọc, gọi thử các endpoint công khai. Không sửa dữ liệu, không chạy bộ test.

## 1. Tổng quan

lamgame.vn là nền tảng nội dung và dịch vụ cho cộng đồng game Việt Nam, xây trên Laravel 11.46 (PHP 8.3 trong container) và một bản fork của Bagisto (e-commerce) được đưa thẳng vào `packages/`.

| Mảng | Nội dung | Dữ liệu hiện có |
|---|---|---|
| Marketplace source game | Seller, duyệt sản phẩm, rút tiền, review, license | 75 sản phẩm, 1 seller, 8 đơn |
| Việc làm game | Crawler TopDev, employer, ứng tuyển | 86 tin, 0 lượt ứng tuyển |
| Forum | Bài, bình luận, vote, huy hiệu, thông báo | 129 bài, 37 bình luận |
| Blog và SEO | Xuất bản theo lịch, API đăng bài, push index | 225 bài |
| Xổ số, Lotto Live, chia sẻ vé | Scrape kết quả, dò vé, sharing API cho app mobile | 4.137 kết quả, 7 profile |
| Thể thao (SportPulse) | Đồng bộ trận, BXH, highlight, thông báo | 35 trận |
| AI Tools và Subscription | Proxy sang II-Agent, gói PayPal | 7 bản ghi subscription |
| Mini game, khóa học, landing page | 48 game HTML5 | |

## 2. Quy mô và kiến trúc

- `app/`: 373 file, khoảng 42.600 dòng. `packages/`: 3.785 file, khoảng 587.000 dòng, gồm 35 thư mục (nhiều module Webkul/Bagisto cùng các module riêng như `LamGame`, `games`, `MagicAI`, `LemonSqueezy`, `Paypal`).
- 1.183 route: 485 route API và 438 route `admin`. 227 bảng, DB khoảng 111 MB.
- 24 tác vụ định kỳ (xổ số mỗi 5 phút, tỷ số trực tiếp mỗi 30 giây, sitemap, push index, sharing).
- Hạ tầng: 8 container Docker (php-fpm, nginx, redis, meilisearch, mailpit, soketi, queue, scheduler) phía sau Cloudflare Tunnel và Traefik, MySQL chạy trên host, Sentry.
- CI/CD: GitHub Actions `ci.yml`, `code-quality.yml` (push và pull request lên `main`, `develop`), `deploy.yml` (SSH deploy sau khi CI xanh), `docker-deploy.yml` (chạy tay).
- Hiệu năng (đo từ origin, bỏ qua cache, ngày 02/12/2026): `/`, `/forum`, `/blog`, `/source-game`, `/ai-tools`, `/api/banners` đều phản hồi trong khoảng 0,1-0,15 giây. Hàng đợi `default` không có job chờ.

## 3. Hạ tầng hiện tại

Chi tiết thay đổi và runbook: [01-OPERATIONS-CHANGELOG.md](01-OPERATIONS-CHANGELOG.md). Tóm tắt:

- Máy chủ dùng chung với nhiều dự án khác: 2 CPU, 7,9 GB RAM, swap dùng khoảng 3,9 GB trên 4,9 GB. Ổ `/` dùng 73%, ổ Docker `/mnt/data` dùng 78%.
- Backup DB hằng ngày chỉ nằm cùng máy, chưa có backup ngoài máy, chưa backup `storage/app/public` và `storage/app/private`.

## 4. Số liệu kinh doanh (02/12/2026)

### 4.1 Đăng ký tài khoản

Bảng `customers`: 165 tài khoản. Phần lớn đăng ký 30 ngày qua nhiều khả năng là bot.

| Tuần (ISO) | Đăng ký | Đã xác minh |
|---|---|---|
| 2026-W40 | 7 | 7 |
| 2026-W41 | 3 | 2 |
| 2026-W42 | 3 | 3 |
| 2026-W43 | 6 | 6 |
| 2026-W44 | 9 | 9 |
| 2026-W45 | 4 | 4 |
| 2026-W46 | 4 | 4 |
| 2026-W47 | 39 | 4 |
| 2026-W48 | 43 | 7 |
| 2026-W49 (chưa hết) | 11 | 1 |

Từ 16/11/2026, đều 5-7 đăng ký mỗi ngày với khoảng 85% chưa xác minh, nhiều địa chỉ `yahoo`, `icloud`, `charter.net`. Xem T-003.

**Cập nhật 02/12/2026 (T-003):** đã chặn bot và xóa 77 tài khoản bot; `customers` còn 88 (73 đã xác minh).

### 4.2 Doanh thu

- Bảng `orders`: 8 đơn. Đơn #1-#3: 3 đơn thử (email yopmail), 20.000.000 gắn nhãn USD (dữ liệu sai tiền tệ). Đơn #4-#7: sản phẩm giá 0, trạng thái `pending`. Đơn #8: 1,50 USD, PayPal, `completed`, 07/10/2026, sản phẩm 'Phòng Thủ'. Xem T-103.
- Subscription: các gói đang bật là Free (0), Pro (9 USD/tháng), Studio (29 USD/tháng). `user_subscriptions`: Pro `pending` 3, Pro `cancelled` 2, Basic `cancelled` 1, Free `active` 1. `subscription_transactions`: 3 dòng, tất cả `cancelled`, số tiền 0. Xem T-108.
- Kết luận: **doanh thu thực tế gần như bằng 0**; phễu thanh toán đang đứt cả ở marketplace lẫn subscription.

### 4.3 AI Tools

- `ai_tool_histories`: 4 dòng từ trước đến nay, 1 người dùng, tất cả vào tháng 06/2026, **cả 4 đều lỗi** (`403 unregistered callers`, `404 gemini-2.0-flash no longer available`, 2 lỗi để trống thông điệp). Không có lượt nào trong 30 ngày. Xem T-004.
- Dịch vụ `lg-ohha-ai` đang `healthy`; chưa kiểm tra chạy thật từ đầu đến cuối.
- **Cập nhật 02/12/2026 (T-004):** nguyên nhân là tài khoản Gemini trả trước hết tiền (HTTP 402) và key OpenAI sai (401); cả AI Tools và AI Chat (qua `lg-ohha-ai`) đều bị ảnh hưởng.

### 4.4 Cách tái tạo số liệu

Chạy bằng tài khoản DB chỉ đọc của lamgame (không ghi mật khẩu vào lệnh):

```sql
-- Đăng ký theo tuần
SELECT YEARWEEK(created_at,1) wk, COUNT(*) n, SUM(is_verified=1) verified
FROM customers WHERE created_at > NOW() - INTERVAL 84 DAY GROUP BY wk ORDER BY wk;

-- Đơn hàng
SELECT o.id, o.status, o.grand_total, o.order_currency_code, p.method, LEFT(o.created_at,10), o.customer_email
FROM orders o LEFT JOIN order_payment p ON p.order_id = o.id ORDER BY o.id;

-- Subscription
SELECT p.slug, s.status, COUNT(*) FROM user_subscriptions s JOIN subscription_plans p ON p.id = s.plan_id GROUP BY p.slug, s.status;
SELECT status, COUNT(*), SUM(amount) FROM subscription_transactions GROUP BY status;

-- AI
SELECT tool_type, status, COUNT(*), COUNT(DISTINCT customer_id), SUM(cost_usd) FROM ai_tool_histories GROUP BY tool_type, status;
```

## 5. Bảo mật

### 5.1 Route ghi dữ liệu không có xác thực bằng middleware

Trong 485 route API có 255 route ghi (POST, PUT, PATCH, DELETE). Phần lớn được bảo vệ bằng `ApiKeyAuth` (223 route), Sanctum hoặc Firebase. Các route ghi sau không có middleware xác thực; mỗi route cần kết luận "cần công khai" hay "cần bảo vệ" (T-001):

| Route | Ghi chú |
|---|---|
| `DELETE api/banners/{id}` | **Cần bảo vệ ngay.** `authorize()` luôn `true`. |
| `POST api/auth/{login,register,forgot-password,reset-password}`, `POST api/customer/login` | Cần công khai; cần chống bot (T-003) |
| `POST/PUT/DELETE api/checkout/*`, `api/compare-items*` | Giỏ hàng và thanh toán của khách; cần công khai |
| `POST api/product/{id}/review`, `POST api/v1/blog/comment/store`, `POST api/contact`, `POST api/v1/hire-request` | Công khai, có throttle; xem xét chống spam |
| `POST api/banners/{id}/track-click`, `track-impression` | Công khai, nên thêm giới hạn chặt hơn |
| `POST api/games/rooms*`, `api/games/{gameKey}/leaderboard` | Công khai theo thiết kế game; throttle 60/phút |
| `POST api/licenses/verify` | Công khai; chỉ throttle mặc định, nên có giới hạn riêng |
| `POST api/course/register`, `POST api/course/status` | Chưa có throttle riêng |
| `POST api/v1/subscription/webhook`, `POST api/webhooks/lemonsqueezy` | Webhook; đã kiểm tra chữ ký (PayPal verify, LemonSqueezy HMAC) |
| `POST/GET/DELETE api/v1/user/tickets` | Xác định theo `fcm_token` của thiết bị; `show`, `destroy` không kiểm tra chủ sở hữu (ticket_id ngẫu nhiên 10 ký tự, rủi ro thấp) |
| `POST api/v2/jobs/{id}/apply` | Công khai; đang đóng băng (T-101) |

Cơ chế `ApiKeyAuth` (`app/Http/Middleware/ApiKeyAuth.php`): tra `admins.api_token` bằng sha256 của header `X-Api-Key`. Một key duy nhất cho mỗi admin, không có phạm vi quyền hạn (scope).

### 5.2 Phụ thuộc có lỗ hổng

`composer audit`: 91 advisory trên 22 package (critical 3, high 24, medium 41, low 10, chưa phân loại 13). Nhiều nhất: `league/commonmark` 14, `phpoffice/phpspreadsheet` 12, `guzzlehttp/guzzle` 9, `symfony/http-foundation` 7, `phpseclib/phpseclib` 6, `laravel/framework` 6, `dompdf/dompdf` 6. Chưa đánh giá khả năng khai thác thực tế. Xem T-002.

**Cập nhật 02/12/2026 (T-002):** sau cập nhật còn 16 advisory trên 4 gói ở production (0 critical, 1 high: CRLF trong luật email của Laravel, chỉ vá ở Laravel 12).

### 5.3 Khác

- File credentials trong `storage/app` (không nằm trong git): `firebase-credentials.json`, `lamgame-474413-*.json` (service account), `paypal_config_backup_*.json`. Xem T-008.
- `docker-compose.yml` chứa `DB_PASSWORD=lg` (đã commit). Redis chưa đặt mật khẩu (chỉ bind `127.0.0.1`).
- Container `lg-ohha-ai` (project khác) mở `0.0.0.0:8100`.
- Không thấy raw SQL nối biến, `env()` ngoài `config/`, `dd()` hay `dump()` trong `app/`.

## 6. Chất lượng code

- **Test**: 1 file `tests/Feature/ApiSmokeTest.php`. `phpunit.xml` không đặt DB riêng, nên chạy test có `RefreshDatabase` có thể ảnh hưởng DB trong `.env`. Xem T-201.
- **Controller quá lớn**: `LamGamePageController` 1.841 dòng, `Api/ProductManageController` 1.071, `HomeController` 1.003, `Api/ForumManageController` 725. Xem T-205.
- **Route trùng tên** `lamgame.ai-subscribe` làm `route:cache` lỗi. Xem T-006.
- **Gói và dịch vụ thừa**: `laravel/octane` (chạy php-fpm), `elasticsearch/elasticsearch` (không có Elasticsearch), Scout đặt `database` trong khi có container Meilisearch, container `lg-mailpit` và `lg-soketi`. Hai gói PayPal đã bị bỏ rơi. Xem T-207.
- **Fork Bagisto** 587.000 dòng làm nâng cấp rất tốn công. Xem T-202, T-203, T-204.
- **Tài liệu lỗi thời**: `README.md` là bản mẫu của Bagisto, `PROJECT_STATUS.md` cập nhật lần cuối 03/09/2026. Xem T-209.
- **Repo**: 51 nhánh remote, thay đổi chưa commit, file APK 6,8 MB trong `public/`. Xem T-210.

## 7. Điểm mạnh

- Phạm vi tính năng rộng và đã chạy production.
- Có Sentry, throttle theo nhóm route, queue Redis, webhook có kiểm tra chữ ký, tài liệu OpenAPI (`docs/openapi*.yaml`).
- Lớp ứng dụng `app/` nhìn chung sạch ở mức cơ bản (xem 5.3).
- Dữ liệu giao dịch còn rất ít, nên chi phí di chuyển khỏi Bagisto thấp hơn nhiều so với sau này.

## 8. Điều chưa xác nhận

- Kết quả CI/CD GitHub sau lần push `b7585e9` (không có quyền xem Actions).
- Lưu lượng truy cập thật: bảng `visits` của lamgame gần như không ghi, cần Cloudflare Analytics hoặc Search Console (T-005).
- Có client mobile nào kết nối WebSocket qua Soketi hay không (T-207). Web hiện không dùng.
- Mức khai thác thực tế của 91 advisory (T-002).
- AI Tools hiện có chạy được không (T-004).
