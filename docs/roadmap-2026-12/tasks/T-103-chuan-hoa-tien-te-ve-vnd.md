# T-103: Chuẩn hóa tiền tệ về VND

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Backend |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Đang làm (bắt đầu 03/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Giá trong database, giao diện và đơn hàng đều dùng một đơn vị tiền tệ nhất quán.

## Bối cảnh và bằng chứng

- Đơn hàng #1-#3 có `grand_total = 20000000` nhưng `order_currency_code = USD` cho sản phẩm 'Source game ô quan unity'. Rõ ràng giá VND đang được lưu dưới nhãn USD. Hiển thị USD cho 20 triệu là sai với người mua.
- Đơn PayPal #8 là 1,50 USD cho sản phẩm 'Phòng Thủ'. Hai loại giá cùng tồn tại.
- Gói subscription tính bằng USD (Pro 9 USD, Studio 29 USD).

## Việc cần làm

- [ ] Quyết định: tiền tệ cơ sở của channel là VND, hiển thị giá VND; USD chỉ dùng để thanh toán PayPal quốc tế (quy đổi tỷ giá cố định, có ghi chú).
- [ ] Kiểm tra cấu hình `channels` và `currencies` trong admin Bagisto; đặt `base_currency` và `default currency` cho phù hợp, thêm tỷ giá VND/USD.
- [ ] Viết migration dữ liệu sửa các sản phẩm và đơn cũ có giá sai đơn vị (làm trên bản sao, kiểm tra từng dòng, có backup).
- [ ] Rà các Blade hiển thị giá (`core()->formatPrice`), email, PDF hóa đơn.
- [ ] Cập nhật gói subscription và cách tính PayPal cho nhất quán (xem T-108).

## Tiêu chí nghiệm thu

- [ ] Mọi giá hiển thị đều là VND với định dạng đúng (ví dụ 200.000 ₫).
- [ ] Không còn bản ghi có giá và tiền tệ mâu thuẫn.
- [ ] Đơn PayPal vẫn hoàn tất và đối soát đúng số tiền USD.

## Rủi ro và lưu ý

- Sửa dữ liệu đơn cũ có thể ảnh hưởng báo cáo. Đơn #1-#3 là đơn thử, có thể để nguyên và đánh dấu.

## Tham chiếu trong repo

- `packages/Webkul/Core (currency)`
- `database/seeders`
- `admin: Settings > Currencies, Channels`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
