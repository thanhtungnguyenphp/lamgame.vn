# T-209: Cập nhật tài liệu dự án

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

Người mới vào đọc README là biết cách chạy và đóng góp.

## Bối cảnh và bằng chứng

- `README.md` hiện vẫn là bản mẫu của Bagisto, không nói gì về lamgame.vn.
- `PROJECT_STATUS.md` cập nhật lần cuối ngày 03/09/2026, thiếu Lotto Live, Sharing API, ứng dụng domino, sơ đồ hạ tầng Docker và các thay đổi 11-12/2026.

## Việc cần làm

- [ ] Viết lại `README.md`: mục tiêu sản phẩm, kiến trúc, cách chạy bằng Docker, biến môi trường, test, deploy, liên kết sang `docs/roadmap-2026-12/`.
- [ ] Cập nhật `PROJECT_STATUS.md` theo thực tế và số liệu mới.
- [ ] Chuyển các tài liệu cũ lỗi thời vào `docs/archive/`.
- [ ] Thêm sơ đồ kiến trúc đơn giản (Cloudflare Tunnel, Traefik, nginx, php-fpm, queue, scheduler, Redis, MySQL).

## Tiêu chí nghiệm thu

- [ ] README mới được một người chưa biết dự án dùng để chạy được môi trường local.

## Tham chiếu trong repo

- `README.md`
- `PROJECT_STATUS.md`
- `DEPLOYMENT_GUIDE.md`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
