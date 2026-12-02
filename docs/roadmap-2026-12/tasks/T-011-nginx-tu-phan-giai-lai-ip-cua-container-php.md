# T-011: nginx tự phân giải lại IP của container PHP

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P2 |
| Team gợi ý | DevOps |
| Ước lượng | 0,5 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Đang làm (bắt đầu 02/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Recreate container `php` không làm site trả 502.

## Bối cảnh và bằng chứng

- Ngày 02/12/2026, sau khi recreate `lg-php`, các trang động trả 502 khoảng 20 giây vì nginx giữ IP cũ của upstream `php:9000` từ lúc khởi động. File tĩnh vẫn phục vụ bình thường.
- Cách xử lý hiện tại: `docker exec lg-web nginx -s reload` sau mỗi lần recreate.

## Việc cần làm

- [ ] Trong `docker/nginx/lamgame.conf`, dùng `resolver 127.0.0.11 valid=10s;` và truyền upstream qua biến: `set $php_upstream php:9000; fastcgi_pass $php_upstream;`.
- [ ] Làm tương tự cho `proxy_pass http://lg-ohha-ai:8000/` (location `/ohha-ai/`).
- [ ] Ghi chú: khi sửa file conf phải ghi đè tại chỗ hoặc restart `lg-web`. Không dùng `sed -i` (xem 01-OPERATIONS-CHANGELOG).
- [ ] Kiểm thử: `docker compose up -d --no-deps --force-recreate php` trong khi chạy `while true; do curl -s -o /dev/null -w '%{http_code}\n' https://lamgame.vn/; sleep 1; done` và xác nhận không có 502 kéo dài.

## Tiêu chí nghiệm thu

- [ ] Recreate `php` chỉ gây lỗi tối đa vài giây.
- [ ] Không cần reload nginx thủ công.

## Rủi ro và lưu ý

- Biến trong `fastcgi_pass` thay đổi cách nginx xử lý `$realpath_root`; kiểm tra lại các trang sau khi sửa.

## Tham chiếu trong repo

- `docker/nginx/lamgame.conf`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
