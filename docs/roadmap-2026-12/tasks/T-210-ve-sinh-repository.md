# T-210: Vệ sinh repository

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 2 (tuần 6-14): Nâng nền tảng và giảm nợ kỹ thuật |
| Ưu tiên | P2 |
| Team gợi ý | Backend |
| Ước lượng | 1 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Repo gọn, rõ nhánh nào còn dùng.

## Bối cảnh và bằng chứng

- Có 51 nhánh remote, nhiều nhánh cũ.
- `public/MOBA_3D_Prototype_Offline_v1.apk` (6,8 MB) chưa commit và đang nằm trong thư mục public. Có các trang domino chưa commit (xem T-104).
- Còn thay đổi chưa commit trong `routes/web.php`, `GenerateSitemap.php`, `store-front-routes.php`.

## Việc cần làm

- [ ] Liệt kê nhánh remote đã merge (`git branch -r --merged origin/main`) và xóa sau khi xác nhận với đội.
- [ ] Quyết định file APK: chuyển sang kho lưu trữ khác (S3/Drive) hoặc Git LFS, không để trong `public/` của repo.
- [ ] Commit hoặc loại bỏ các thay đổi dang dở, nếu cần mở PR riêng.
- [ ] Thêm hook Pint (`laravel/pint` đã cài) vào CI để thống nhất định dạng.
- [ ] Cập nhật `.gitignore` cho các file sinh ra như `storage/app/*.json` credentials, `*.bak`.

## Tiêu chí nghiệm thu

- [ ] Còn dưới 15 nhánh remote đang hoạt động.
- [ ] `git status` sạch trên nhánh `main`.

## Tham chiếu trong repo

- `.gitignore`
- `public/`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
