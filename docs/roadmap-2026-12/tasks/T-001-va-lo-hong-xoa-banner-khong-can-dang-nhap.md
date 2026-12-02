# T-001: Vá lỗ hổng xóa banner không cần đăng nhập

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P0 |
| Team gợi ý | Backend |
| Ước lượng | 0,5 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Đang làm (bắt đầu 02/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Chỉ người có quyền quản trị mới gọi được các route ghi của package Banner.

## Bối cảnh và bằng chứng

- Route `DELETE /api/banners/{id}` trỏ tới `LamGame\Banner\Http\Controllers\Api\BannerController@destroy`. Middleware chỉ có `api` và `ThrottleRequests:60,1`.
- `DeleteBannerRequest::authorize()` (packages/LamGame/Banner/src/Http/Requests/DeleteBannerRequest.php) luôn `return true`, comment ghi 'allow all authenticated users' nhưng không kiểm tra gì. Bất kỳ ai trên Internet xóa được banner và file ảnh trong disk `public`, chỉ bị giới hạn 60 lần mỗi phút.
- Đã xác nhận bằng đọc code và gọi thử với id không hợp lệ (`/api/banners/0` trả 400 từ controller, tức request đã qua bước authorize). Chưa gọi xóa thật.
- Package còn `BannerManagementController` (cùng thư mục Controllers/Api) có `destroy` ở khoảng dòng 171; cần xác định route nào trỏ tới nó.

## Việc cần làm

- [ ] Chạy `php artisan route:list --path=banners` và liệt kê mọi route ghi (POST, PUT, PATCH, DELETE) của package Banner.
- [ ] Đưa các route ghi vào nhóm middleware `api.key` (class `App\Http\Middleware\ApiKeyAuth`, header `X-Api-Key`, so khớp sha256 với `admins.api_token`). Giữ công khai: các GET, `track-click`, `track-impression`.
- [ ] Sửa `authorize()` để kiểm tra quyền thật, không trả `true` cố định.
- [ ] Hỏi chủ các công cụ đang gọi DELETE banner (admin UI, Ohha Studio) và cấp `X-Api-Key` cho họ trước khi deploy.
- [ ] Viết test Pest: không key trả 401, key sai trả 401, key đúng trả 200 (dùng DB test, xem T-201).
- [ ] Rà các route `api/*` ghi dữ liệu không có `ApiKeyAuth`, `Authenticate`, `FirebaseAuth`, ghi kết luận từng route vào PR (danh sách ở `00-ASSESSMENT.md`, mục 5).

## Tiêu chí nghiệm thu

- [ ] `DELETE /api/banners/{id}` không có key trả 401, có key hợp lệ trả 200.
- [ ] Test tự động cho 3 trường hợp trên chạy trong CI.
- [ ] Có bảng kết luận cho từng route ghi công khai (cần công khai hay cần bảo vệ).

## Rủi ro và lưu ý

- Nếu một ứng dụng bên ngoài đang gọi DELETE không key thì sẽ bị 401 sau deploy. Cần thông báo trước.

## Tham chiếu trong repo

- `packages/LamGame/Banner/`
- `app/Http/Middleware/ApiKeyAuth.php`
- `bootstrap/app.php (alias `api.key`)`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
