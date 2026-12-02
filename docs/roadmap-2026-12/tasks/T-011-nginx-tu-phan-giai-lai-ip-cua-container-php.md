# T-011: nginx tự phân giải lại IP của container PHP

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo |
| Ưu tiên | P2 |
| Team gợi ý | DevOps |
| Ước lượng | 0,5 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Xong (02/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Recreate container `php` không làm site trả 502.

## Bối cảnh và bằng chứng

- Ngày 02/12/2026, sau khi recreate `lg-php`, các trang động trả 502 khoảng 20 giây vì nginx giữ IP cũ của upstream `php:9000` từ lúc khởi động. File tĩnh vẫn phục vụ bình thường.
- Cách xử lý hiện tại: `docker exec lg-web nginx -s reload` sau mỗi lần recreate.

## Việc cần làm

- [x] Trong `docker/nginx/lamgame.conf`, dùng `resolver 127.0.0.11 valid=10s;` và truyền upstream qua biến: `set $php_upstream php:9000; fastcgi_pass $php_upstream;`.
- [x] Làm tương tự cho `proxy_pass http://lg-ohha-ai:8000/` (location `/ohha-ai/`).
- [x] Ghi chú: khi sửa file conf phải ghi đè tại chỗ hoặc restart `lg-web`. Không dùng `sed -i` (xem 01-OPERATIONS-CHANGELOG).
- [x] Kiểm thử: `docker compose up -d --no-deps --force-recreate php` trong khi chạy `while true; do curl -s -o /dev/null -w '%{http_code}\n' https://lamgame.vn/; sleep 1; done` và xác nhận không có 502 kéo dài.

## Tiêu chí nghiệm thu

- [x] Recreate `php` chỉ gây lỗi tối đa vài giây.
- [x] Không cần reload nginx thủ công.

## Kết quả (02/12/2026)

- Thay đổi trong `docker/nginx/lamgame.conf`: thêm `resolver 127.0.0.11 valid=5s ipv6=off;`, `fastcgi_pass` dùng biến `$php_upstream` trỏ tới `lg-php:9000`, và location `/ohha-ai/` dùng biến `$ohha_ai_upstream` cùng `rewrite ^/ohha-ai/(.*)$ /$1 break;`.
- Dùng tên container duy nhất `lg-php` thay vì alias `php`: alias có thể trùng với container của dự án khác trên mạng chung `shared-network`.
- Với `proxy_pass` dạng biến, nginx không tự ánh xạ phần tiền tố của location, nên phải có `rewrite ... break` để `/ohha-ai/health` tới upstream thành `/health` như trước.
- Đo nghiệm thu: chạy `docker compose up -d --no-deps --force-recreate php` trong lúc gọi `https://lamgame.vn/blog` mỗi 0,5 giây: **135 request, 0 request không phải 200**. Trước khi sửa, cùng thao tác gây khoảng 20 giây 502.
- Kiểm tra hồi quy: các trang `/`, `/blog`, `/forum`, `/source-game`, `/ai-tools`, API, `?page=2`, 404, redirect `/index.php/...`, file tĩnh và `/ohha-ai/health` đều cho kết quả như trước.
- Lợi ích thêm: nginx không còn lỗi `host not found in upstream` và khởi động được khi `lg-ohha-ai` (project khác) chưa chạy.
- Lưu ý: Docker DNS trả về tên theo mạng nội bộ; nếu đổi tên container `lg-php` trong `docker-compose.yml` thì phải đổi biến `$php_upstream`.

## Rủi ro và lưu ý

- Biến trong `fastcgi_pass` thay đổi cách nginx xử lý `$realpath_root`; kiểm tra lại các trang sau khi sửa.

## Tham chiếu trong repo

- `docker/nginx/lamgame.conf`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
