# T-013: Xóa tài khoản quản trị dùng email yopmail

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P0 |
| Team gợi ý | Backend |
| Ước lượng | 0,5 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Xong (02/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Không còn tài khoản quản trị nào mà người ngoài có thể chiếm quyền.

## Bối cảnh và bằng chứng

- Phát hiện trong T-003 (02/12/2026): `POST /api/auth/register` công khai từng tạo tài khoản `Admin` với `role_id = 1` (vai trò "Administrator", `permission_type = all`). Endpoint đã tắt ở commit `11890b7`.
- Còn 4 tài khoản Administrator đang hoạt động dùng email **yopmail** (dịch vụ hộp thư dùng một lần, ai cũng đọc được nếu biết địa chỉ), tạo tháng 10/2025: #8 "Test User", #12 "Nguyễn Văn Admin", #13 "tungdd", #14 "gia bao". Người có địa chỉ hộp thư có thể đặt lại mật khẩu và đăng nhập trang quản trị với toàn quyền.
- Rà soát trước khi xóa: không bảng nào có dữ liệu trỏ tới 4 tài khoản (7 khóa ngoại tới `admins`: `admin_user_info`, `companies`, `customers.banned_by`, `forum_reports`, `job_import_logs`, `job_postings`, `products`, đều 0 dòng). Có 15 token Sanctum của 4 tài khoản, dùng lần cuối 19/10/2025. Sau khi xóa vẫn còn Administrator #1.
- Chủ dự án quyết định xóa (02/12/2026).

## Việc cần làm

- [x] Backup DB trước khi xóa.
- [x] Xóa 15 token Sanctum của 4 tài khoản và 4 bản ghi `admins` trong một transaction.
- [x] Kiểm chứng: 4 tài khoản không còn, Administrator #1 và trang quản trị vẫn đăng nhập được, API quản trị dùng `X-Api-Key` vẫn chạy.
- [x] Rà các token Sanctum còn lại của admin và các tài khoản admin khác.

## Tiêu chí nghiệm thu

- [x] Không còn tài khoản admin dùng email yopmail.
- [x] Site và trang quản trị hoạt động bình thường.

## Kết quả (02/12/2026)

- Backup DB trước khi xóa: `storage/app/db-backups/lamgame_20261202_171211.sql.gz`. Bản ghi đã xóa lưu riêng ngoài repo (quyền 600): `/root/lamgame-cleanup-2026-12-02/T-013/deleted-records.json` và `deleted-orphan-tokens.json`.
- Đã xóa trong một transaction: **4 tài khoản** Administrator dùng email yopmail (#8, #12, #13, #14) và **15 token Sanctum** của chúng (dùng lần cuối 19/10/2025). Lệnh xóa kiểm tra lại đúng 4 tài khoản, cả 4 đều đuôi `@yopmail.com`, trước khi chạy.
- Đã xóa **96 token Sanctum mồ côi** thuộc các admin bị xóa từ trước (#3: 40, #6: 35, #9: 13, #7: 3, #5: 2, #4, #10, #11: mỗi tài khoản 1). Không token nào còn dùng được vì tài khoản chủ không còn.
- Kiểm chứng: không còn admin yopmail; Administrator duy nhất là #1 (`lamgame.vn`); `/admin/login` 200, `/admin/dashboard` chuyển hướng đăng nhập, API quản trị không có key trả 401; `scripts/smoke-check.sh` đạt.

### Còn lại cho chủ dự án
| Admin | Vai trò | Ghi chú |
|---|---|---|
| #1 LGame (`lamgame.vn`) | Administrator | 3 token Sanctum (`api-token`, `test-banner-api`, `test`), dùng lần cuối 07/05/2026; có `api_token` cho `X-Api-Key` |
| #2 Jennie (gmail) | JobPost | 3 token chưa từng dùng; có `api_token` |
| #15 Falcon Games | JobPost | có `api_token` |
| #16 Tom Nguyen (gmail) | Content manament | có `api_token` |

Đề xuất:
1. Xóa 6 token Sanctum còn lại nếu không còn công cụ nào dùng (đều không dùng trong 90 ngày, và tên `test`, `test-banner-api` cho thấy là token thử).
2. Đặt hạn cho token Sanctum (`config/sanctum.php`, `expiration`, ví dụ 30 ngày); hiện mọi token không bao giờ hết hạn.
3. Xác nhận #2, #15, #16 còn cần quyền quản trị, và đổi `api_token` (`X-Api-Key`) của những tài khoản không còn dùng.
4. Bật xác thực hai lớp cho trang quản trị nếu có thể.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
