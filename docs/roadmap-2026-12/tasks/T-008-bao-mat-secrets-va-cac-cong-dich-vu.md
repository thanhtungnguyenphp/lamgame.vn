# T-008: Bảo mật secrets và các cổng dịch vụ

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P1 |
| Team gợi ý | DevOps |
| Ước lượng | 1,5 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Không còn secret nằm rải rác trên đĩa và không còn cổng dịch vụ nội bộ mở ra Internet.

## Bối cảnh và bằng chứng

- Trong `storage/app` có file credentials: `firebase-credentials.json`, `lamgame-474413-*.json` (service account Google, kèm symlink `google-service-account.json`) và `paypal_config_backup_20261006190245.json`. Chúng không nằm trong git nhưng không cần để ở đó.
- `docker-compose.yml` chứa `DB_USERNAME=lg` và `DB_PASSWORD=lg` (đã commit) trong `environment` của php, queue, scheduler.
- Redis container không đặt mật khẩu (hiện chỉ bind `127.0.0.1`).
- Container `lg-ohha-ai` (project khác, `ailamgamevn`) đang mở `0.0.0.0:8100` ra ngoài, trong khi Laravel truy cập nó qua mạng Docker.

## Việc cần làm

- [ ] Kiểm tra file nào còn được code dùng (`grep -r firebase-credentials app config`), chuyển đường dẫn vào biến môi trường và đặt quyền 600. Xóa `paypal_config_backup_*.json` sau khi xác nhận không cần.
- [ ] Đổi mật khẩu DB `lg`, chuyển cấu hình DB ra `env_file` hoặc Docker secret thay vì viết thẳng trong compose. Lưu ý trong compose hiện `DB_*` ghi đè `.env` của container.
- [ ] Đặt `requirepass` cho Redis và cập nhật `REDIS_PASSWORD` ở `.env` cùng compose.
- [ ] Bind cổng 8100 của `lg-ohha-ai` vào `127.0.0.1` hoặc bỏ `ports`. Chỉ làm sau khi xác nhận không có client ngoài dùng.
- [ ] Rà `APP_DEBUG_ALLOWED_IPS=*` trong `.env` (giá trị `*` không phải wildcard theo code hiện tại) và bỏ nếu không dùng.
- [ ] Quét secret: `gitleaks detect` trên toàn bộ lịch sử git, xử lý nếu có.

## Tiêu chí nghiệm thu

- [ ] `ss -ltn` không còn cổng nội bộ nào lắng nghe `0.0.0.0` ngoài 80/443 do reverse proxy quản lý.
- [ ] Không còn mật khẩu DB dạng văn bản trong repo.
- [ ] Site, queue và scheduler chạy bình thường sau khi đổi mật khẩu.

## Rủi ro và lưu ý

- Đổi mật khẩu DB làm queue và scheduler mất kết nối nếu quên cập nhật một nơi. Thực hiện ngoài giờ cao điểm và có kế hoạch quay lại.

## Tham chiếu trong repo

- `docker-compose.yml`
- `storage/app/`
- `.env`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
