# T-201: Nền tảng test cho các đường tiền

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 2 (tuần 6-14): Nâng nền tảng và giảm nợ kỹ thuật |
| Ưu tiên | P0 |
| Team gợi ý | Backend + QA |
| Ước lượng | 8 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-006](T-006-sua-trung-ten-route-lamgame-ai-subscribe-de-rout.md) |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Các luồng liên quan đến tiền có test tự động và CI chặn merge khi test đỏ.

## Bối cảnh và bằng chứng

- Toàn dự án chỉ có 1 file test: `tests/Feature/ApiSmokeTest.php` (118 dòng toàn thư mục `tests`).
- `phpunit.xml` đặt `APP_ENV=testing`, cache array, queue sync, nhưng **không** đặt biến `DB_*`. Nếu một test dùng `RefreshDatabase`, nó có thể chạy trên DB trong `.env`. Đây là rủi ro mất dữ liệu.
- CI đã có (`ci.yml`, `code-quality.yml`) chạy khi push lên `main` và `develop`.

## Việc cần làm

- [ ] Cấu hình DB riêng cho test (SQLite in-memory hoặc MySQL `lamgame_test`) trong `phpunit.xml`. Thêm guard trong `tests/TestCase.php`: dừng nếu tên DB không chứa `test`.
- [ ] Tạo factory và seeder tối thiểu cho customer, product, order, subscription.
- [ ] Viết test (Pest) cho: tạo đơn và chuyển trạng thái, webhook PayPal (hợp lệ, sai chữ ký, gửi lặp), webhook LemonSqueezy (`hash_hmac`), webhook cổng VN (T-102), cấp license, tải file có chữ ký (T-105), kiểm tra quota subscription, xác thực API key (T-001).
- [ ] Thêm test hợp đồng cho các API được app mobile dùng (sharing, lottery) dựa trên `docs/openapi-sharing-v1.yaml`.
- [ ] CI: chạy test trên mọi pull request, bắt buộc xanh trước khi merge (branch protection).
- [ ] Đo độ phủ cho các thư mục `app/Services`, `app/Http/Controllers/Api`; mục tiêu ban đầu 60% cho các file liên quan đến tiền.

## Tiêu chí nghiệm thu

- [ ] Test chạy trên DB riêng, có guard chống chạy nhầm.
- [ ] Có ít nhất 40 test cho các luồng tiền và xác thực, CI xanh.
- [ ] Branch protection bật cho `main`.

## Rủi ro và lưu ý

- Test cho code Bagisto vendored có thể khó. Bắt đầu từ lớp ứng dụng ở `app/`.

## Tham chiếu trong repo

- `phpunit.xml`
- `tests/`
- `.github/workflows/ci.yml`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
