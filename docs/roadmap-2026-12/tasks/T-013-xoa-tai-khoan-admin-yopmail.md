# T-013: Xóa tài khoản quản trị dùng email yopmail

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

Không còn tài khoản quản trị nào mà người ngoài có thể chiếm quyền.

## Bối cảnh và bằng chứng

- Phát hiện trong T-003 (02/12/2026): `POST /api/auth/register` công khai từng tạo tài khoản `Admin` với `role_id = 1` (vai trò "Administrator", `permission_type = all`). Endpoint đã tắt ở commit `11890b7`.
- Còn 4 tài khoản Administrator đang hoạt động dùng email **yopmail** (dịch vụ hộp thư dùng một lần, ai cũng đọc được nếu biết địa chỉ), tạo tháng 10/2025: #8 "Test User", #12 "Nguyễn Văn Admin", #13 "tungdd", #14 "gia bao". Người có địa chỉ hộp thư có thể đặt lại mật khẩu và đăng nhập trang quản trị với toàn quyền.
- Rà soát trước khi xóa: không bảng nào có dữ liệu trỏ tới 4 tài khoản (7 khóa ngoại tới `admins`: `admin_user_info`, `companies`, `customers.banned_by`, `forum_reports`, `job_import_logs`, `job_postings`, `products`, đều 0 dòng). Có 15 token Sanctum của 4 tài khoản, dùng lần cuối 19/10/2025. Sau khi xóa vẫn còn Administrator #1.
- Chủ dự án quyết định xóa (02/12/2026).

## Việc cần làm

- [ ] Backup DB trước khi xóa.
- [ ] Xóa 15 token Sanctum của 4 tài khoản và 4 bản ghi `admins` trong một transaction.
- [ ] Kiểm chứng: 4 tài khoản không còn, Administrator #1 và trang quản trị vẫn đăng nhập được, API quản trị dùng `X-Api-Key` vẫn chạy.
- [ ] Rà các token Sanctum còn lại của admin và các tài khoản admin khác.

## Tiêu chí nghiệm thu

- [ ] Không còn tài khoản admin dùng email yopmail.
- [ ] Site và trang quản trị hoạt động bình thường.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
