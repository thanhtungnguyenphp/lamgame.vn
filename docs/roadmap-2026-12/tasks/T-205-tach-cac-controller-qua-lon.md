# T-205: Tách các controller quá lớn

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 2 (tuần 6-14): Nâng nền tảng và giảm nợ kỹ thuật |
| Ưu tiên | P2 |
| Team gợi ý | Backend |
| Ước lượng | 8 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-201](T-201-nen-tang-test-cho-cac-duong-tien.md) |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Giảm độ phức tạp của các controller lớn để dễ sửa và test.

## Bối cảnh và bằng chứng

- `app/Http/Controllers/LamGamePageController.php` 1.841 dòng, `Api/ProductManageController.php` 1.071, `HomeController.php` 1.003, `Api/ForumManageController.php` 725, `Api/BlogPublishController.php` 472.
- Logic nghiệp vụ nằm trong controller khiến khó test và dễ lỗi khi sửa.

## Việc cần làm

- [ ] Với mỗi controller: nhóm các action theo miền (trang tĩnh, AI Tools, source game, job...), chuyển logic sang Service/Action, controller chỉ nhận request và trả response.
- [ ] Có test hành vi trước khi refactor (T-201) để bảo đảm không đổi kết quả.
- [ ] Làm theo từng PR nhỏ, mỗi PR một controller.
- [ ] Dùng Form Request cho validation.

## Tiêu chí nghiệm thu

- [ ] Không controller nào quá 400 dòng.
- [ ] Test tương ứng xanh, không đổi hành vi (so sánh response trước sau).

## Rủi ro và lưu ý

- Refactor khi đang đóng băng một số mảng (T-101) giảm rủi ro: ưu tiên controller của mảng đóng băng trước.

## Tham chiếu trong repo

- `app/Http/Controllers/`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
