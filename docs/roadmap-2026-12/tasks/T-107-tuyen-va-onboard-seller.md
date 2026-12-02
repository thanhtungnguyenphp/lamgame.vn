# T-107: Tuyển và onboard seller

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P1 |
| Team gợi ý | Backend + Product |
| Ước lượng | 6 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-104](T-104-trang-phap-ly-va-tin-cay-cho-cua-hang.md) |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Số seller tăng từ 1 lên ít nhất 5 trong giai đoạn này, với quy trình đăng ký, duyệt, KYC và nhận tiền rõ ràng.

## Bối cảnh và bằng chứng

- Hiện có 1 seller. Hệ thống seller đã có: đăng ký, duyệt, dashboard, CRUD sản phẩm, version, earnings, withdrawals (21 route `seller/*`).
- `FEATURE_AUDIT_REPORT.md`: thiếu KYC seller, chi trả (payout) chưa chạy thật.

## Việc cần làm

- [ ] Soạn chính sách hoa hồng và điều khoản seller (liên kết T-104).
- [ ] KYC cơ bản: thu thông tin cá nhân/doanh nghiệp, giấy tờ, tài khoản ngân hàng; admin duyệt trước khi cho bán.
- [ ] Hoàn thiện payout: quy trình rút tiền (`SourceGameWithdrawal`), lịch chi trả, đối soát với cổng thanh toán.
- [ ] Trang giới thiệu cho seller (landing) và email mời, nhắm đến cộng đồng game dev Việt, kênh Facebook, Discord.
- [ ] Quy trình duyệt sản phẩm (đã có `ProductApproved`, `ProductRejected`): tiêu chí duyệt rõ ràng, thời gian duyệt tối đa 48 giờ.
- [ ] Hỗ trợ seller đăng sản phẩm đầu tiên (tài liệu hướng dẫn, mẫu mô tả).

## Tiêu chí nghiệm thu

- [ ] Có ít nhất 5 seller được duyệt và 15 sản phẩm mới của seller ngoài.
- [ ] Một lần chi trả thử cho seller thành công từ đầu đến cuối.
- [ ] Có tài liệu hướng dẫn seller.

## Rủi ro và lưu ý

- Vấn đề pháp lý và thuế của việc chi trả cho seller. Cần tư vấn.

## Tham chiếu trong repo

- `app/Models/SourceGameSeller.php`
- `app/Models/SourceGameWithdrawal.php`
- `app/Http/Middleware/CheckSeller.php`
- `docs/source-game/`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
