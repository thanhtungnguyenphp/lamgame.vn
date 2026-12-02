# T-203: Spike nâng Laravel 11 lên bản mới

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 2 (tuần 6-14): Nâng nền tảng và giảm nợ kỹ thuật |
| Ưu tiên | P1 |
| Team gợi ý | Backend |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-201](T-201-nen-tang-test-cho-cac-duong-tien.md) |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Biết chắc chi phí, rủi ro và lộ trình nâng Laravel, kèm bản chạy thử trên nhánh riêng.

## Bối cảnh và bằng chứng

- Hiện dùng Laravel 11.46.0. Theo lịch phát hành do Laravel công bố, Laravel 11 đã qua giai đoạn hỗ trợ bảo mật (cần kiểm tra lại tài liệu chính thức tại thời điểm làm).
- Fork Bagisto vendored và nhiều package bên thứ ba có thể chưa tương thích bản mới.

## Việc cần làm

- [ ] Đọc upgrade guide của bản Laravel mục tiêu và release notes của Bagisto.
- [ ] Tạo nhánh `spike/laravel-upgrade`, chạy `composer why-not laravel/framework <phiên-bản>` để tìm các package chặn.
- [ ] Liệt kê từng package cần nâng, thay hoặc fork, kèm ước lượng.
- [ ] Nâng thử trong container tách biệt, chạy test (T-201) và smoke test, ghi các lỗi gặp.
- [ ] Viết báo cáo: khả thi hay không, các bước, thời gian, rủi ro, và khuyến nghị có làm trước hay sau T-204.

## Tiêu chí nghiệm thu

- [ ] Có báo cáo spike được review.
- [ ] Có nhánh chạy được hoặc danh sách chặn rõ ràng.

## Rủi ro và lưu ý

- Nếu fork Bagisto là điểm chặn chính, nâng cấp sẽ nên đi cùng T-204 thay vì làm riêng.

## Tham chiếu trong repo

- `composer.json`
- `packages/Webkul`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
