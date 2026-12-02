# T-007: Backup ra ngoài máy và quy trình khôi phục

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P0 |
| Team gợi ý | DevOps |
| Ước lượng | 1,5 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Tạm hoãn (02/12/2026, theo quyết định chủ dự án). Chưa có backup ngoài máy |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Có bản sao dữ liệu ở nơi khác máy chủ và đã thử khôi phục thành công.

## Bối cảnh và bằng chứng

- Chỉ có backup DB hằng ngày (cron 03:30, `scripts/backup-db.sh`), giữ 7 ngày, lưu cùng ổ đĩa tại `storage/app/db-backups`. Mất máy hoặc hỏng ổ là mất cả hai.
- Chưa backup `storage/app/public` (ảnh upload, khoảng 65 MB) và `storage/app/private` (khoảng 4 MB, gồm file zip sản phẩm đang bán trong `product_downloadable_links`).
- Máy dùng chung với nhiều dự án khác, ổ `/` đang dùng 73% và `/mnt/data` 78%.

## Việc cần làm

- [ ] Chọn nơi lưu: Backblaze B2, S3 hoặc Google Drive (rclone), mã hóa phía client.
- [ ] Mở rộng `scripts/backup-db.sh` hoặc thêm script mới để đồng bộ `db-backups`, `storage/app/public`, `storage/app/private` và `.env` (mã hóa) ra ngoài máy hằng ngày.
- [ ] Giữ 7 bản ngày, 4 bản tuần, 3 bản tháng.
- [ ] Viết `docs/roadmap-2026-12/runbooks/RESTORE.md`: các lệnh khôi phục DB (`zcat file | mysql`) và file, thời gian dự kiến.
- [ ] Diễn tập khôi phục sang một DB tạm và so sánh số dòng các bảng chính (`customers`, `orders`, `products`, `blogs`).
- [ ] Thêm cảnh báo khi cron backup không chạy hoặc file nhỏ bất thường.

## Tiêu chí nghiệm thu

- [ ] Có bản sao ngoài máy cập nhật trong 24 giờ.
- [ ] Đã khôi phục thử thành công và ghi thời gian thực hiện trong RESTORE.md.
- [ ] Có cảnh báo khi backup thất bại.

## Rủi ro và lưu ý

- Thông tin kết nối nơi lưu là bí mật: lưu ngoài repo.

## Tham chiếu trong repo

- `scripts/backup-db.sh`
- `/etc/cron.d/lamgame-backup`
- `storage/app/`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
