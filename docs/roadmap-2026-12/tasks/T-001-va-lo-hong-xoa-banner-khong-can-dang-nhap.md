# T-001: Vá lỗ hổng xóa banner không cần đăng nhập

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P0 |
| Team gợi ý | Backend |
| Ước lượng | 0,5 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Xong phần vá (02/12/2026), còn 2 mục theo dõi |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Chỉ người có quyền quản trị mới gọi được các route ghi của package Banner.

## Bối cảnh và bằng chứng

- Route `DELETE /api/banners/{id}` trỏ tới `LamGame\Banner\Http\Controllers\Api\BannerController@destroy`. Middleware chỉ có `api` và `ThrottleRequests:60,1`.
- `DeleteBannerRequest::authorize()` (packages/LamGame/Banner/src/Http/Requests/DeleteBannerRequest.php) luôn `return true`, comment ghi 'allow all authenticated users' nhưng không kiểm tra gì. Bất kỳ ai trên Internet xóa được banner và file ảnh trong disk `public`, chỉ bị giới hạn 60 lần mỗi phút.
- Đã xác nhận bằng đọc code và gọi thử với id không hợp lệ (`/api/banners/0` trả 400 từ controller, tức request đã qua bước authorize). Chưa gọi xóa thật.
- Package còn `BannerManagementController` (cùng thư mục Controllers/Api) có `destroy` ở khoảng dòng 171; cần xác định route nào trỏ tới nó.

## Việc cần làm

- [x] Chạy `php artisan route:list --path=banners` và liệt kê mọi route ghi (POST, PUT, PATCH, DELETE) của package Banner.
- [x] Đưa các route ghi vào nhóm middleware `api.key` (class `App\Http\Middleware\ApiKeyAuth`, header `X-Api-Key`, so khớp sha256 với `admins.api_token`). Giữ công khai: các GET, `track-click`, `track-impression`.
- [x] Sửa `authorize()` để kiểm tra quyền thật, không trả `true` cố định.
- [ ] (Còn lại) Hỏi chủ các công cụ đang gọi DELETE banner (admin UI, Ohha Studio) và cấp `X-Api-Key` cho họ trước khi deploy.
- [ ] (Một phần) Viết test Pest: không key trả 401, key sai trả 401, key đúng trả 200 (dùng DB test, xem T-201).
- [x] Rà các route `api/*` ghi dữ liệu không có `ApiKeyAuth`, `Authenticate`, `FirebaseAuth`, ghi kết luận từng route vào PR (danh sách ở `00-ASSESSMENT.md`, mục 5).

## Tiêu chí nghiệm thu

- [x] `DELETE /api/banners/{id}` không có key trả 401, có key hợp lệ trả 200.
- [ ] Test tự động cho 3 trường hợp trên chạy trong CI.
- [x] Có bảng kết luận cho từng route ghi công khai (cần công khai hay cần bảo vệ).

## Kết quả (02/12/2026)

**Đã làm**
- `packages/LamGame/Banner/src/Routes/api.php`: tách `DELETE /api/banners/{id}` sang nhóm middleware `api`, `api.key`, `throttle:60,1`. Các route công khai còn lại (đọc banner, `track-click`, `track-impression`) giữ nguyên.
- `packages/LamGame/Banner/src/Http/Requests/DeleteBannerRequest.php`: `authorize()` chỉ cho phép khi `ApiKeyAuth` đã gắn một `Admin` thật vào request (`auth_admin instanceof Admin`), không còn `return true`.
- `tests/Feature/ApiSmokeTest.php`: thêm 3 case vào `managementEndpoints` (`GET /api/manage/banners`, `DELETE /api/manage/banners/1`, `DELETE /api/banners/1`), cùng mẫu với các route quản trị khác.
- Báo cáo từng route: [reports/PUBLIC-WRITE-ROUTES.md](../reports/PUBLIC-WRITE-ROUTES.md).

**Kiểm chứng trên site thật** (sau khi restart `lg-php`): `DELETE /api/banners/0` và `/api/banners/999999` không key trả 401 `Invalid API key` (trước đây `/0` đi qua `authorize()` và trả 400 từ controller); key sai trả 401; `GET /api/manage/banners` không key trả 401; `GET /api/banners`, `/positions`, `/position/homepage_hero` và `POST .../track-click` vẫn 200. Kiểm tra bằng tinker: `authorize()` trả `false` khi không có admin, `false` khi `auth_admin` là chuỗi giả mạo, `true` khi là `Admin` thật.

**Còn 2 mục theo dõi**
1. **Xác nhận người gọi.** Trong log nginx hiện còn (khoảng 1 giờ) lời gọi `DELETE /api/banners/*` duy nhất là lần thử của chính task này. Log quá ngắn để kết luận, nên cần hỏi chủ các công cụ quản trị (admin UI, Ohha Studio) có dùng endpoint này không. Nếu có, họ cần gửi header `X-Api-Key`. Endpoint tương đương dành cho quản trị là `DELETE /api/manage/banners/{id}`.
2. **Test tự động.** PHPUnit và Pest không được cài trong container production (`composer install --no-dev`), nên 3 case mới chưa chạy được ở đây; chúng chạy khi có CI hoặc môi trường test (T-201, T-206). Trường hợp "key đúng trả 200" chưa có test tự động vì cần DB test có admin và `api_token`; hiện chỉ kiểm chứng bằng tinker như trên.

**Phát hiện thêm** (đã ghi vào báo cáo và các task liên quan)
- Nhóm `api` không có giới hạn tốc độ mặc định (xem báo cáo). Đã bổ sung vào T-003.
- Hai route debug công khai dạng closure `GET /test-banner-admin` và `GET /debug-banner-list` trong `packages/LamGame/Banner/src/Routes/admin.php`. Chúng làm `route:cache` lỗi, bổ sung vào T-006.

## Rủi ro và lưu ý

- Nếu một ứng dụng bên ngoài đang gọi DELETE không key thì sẽ bị 401 sau deploy. Cần thông báo trước.

## Tham chiếu trong repo

- `packages/LamGame/Banner/`
- `app/Http/Middleware/ApiKeyAuth.php`
- `bootstrap/app.php (alias `api.key`)`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
