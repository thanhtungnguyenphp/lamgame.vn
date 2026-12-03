# T-103: Chuẩn hóa tiền tệ về VND

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Backend |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Xong (03/12/2026), theo phương án B |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Giá trong database, giao diện và đơn hàng đều dùng một đơn vị tiền tệ nhất quán.

## Bối cảnh và bằng chứng

- Đơn hàng #1-#3 có `grand_total = 20000000` nhưng `order_currency_code = USD` cho sản phẩm 'Source game ô quan unity'. Rõ ràng giá VND đang được lưu dưới nhãn USD. Hiển thị USD cho 20 triệu là sai với người mua.
- Đơn PayPal #8 là 1,50 USD cho sản phẩm 'Phòng Thủ'. Hai loại giá cùng tồn tại.
- Gói subscription tính bằng USD (Pro 9 USD, Studio 29 USD).

## Hiện trạng kiểm tra ngày 03/12/2026

- **Yêu cầu của chủ dự án (03/12/2026):** chuẩn hóa tiền tệ, nhưng khi thanh toán PayPal phải chuyển sang USD để tránh lỗi PayPal. Các cổng thanh toán khác chủ dự án sẽ phân tích, đăng ký và báo sau (T-102).
- **Channel `default`:** `base_currency` = **USD** (id 2), bật cả VND và USD. Bảng `currency_exchange_rates` **trống**. Cấu hình VND có `decimal = 2`, sai vì VND không có số lẻ.
- **Sản phẩm:** 75 dòng `product_flat` (locale vi) đều có giá USD, nhất quán: 0; 4,99; 9,99; 19,99; 29,99; 39,99; 49,99; 59,99; 79,99. Cột riêng `display_price_usd` trùng với `price`; `HomepageV2Service` dùng cột này để lọc và sắp xếp giá. 13 sản phẩm (id 115-127) không có tên ở locale vi.
- **Hiển thị:**
  - Các trang lamgame tự in giá bằng helper `format_usd()` (`app/Helpers/price.php`, dạng "$19.99") ở `source-card`, `source-game-detail`, `seller-profile`, `collection-detail`.
  - Schema.org và Open Graph ghi `priceCurrency: USD` cố định.
  - Checkout, giỏ hàng và email của Bagisto dùng `core()->currency()` theo tiền tệ phiên.
- **PayPal** (`paypal_smart_button`, đang bật):
  - `SmartButtonController::buildRequestBody()` ép `currency_code = 'USD'` từ ngày 06/10/2026 (commit `78d5464`), để sửa lỗi `DECIMALS_NOT_SUPPORTED` khi còn dùng VND.
  - Số tiền lại lấy từ `$cart->sub_total` và `$item->price`, tức tiền **theo tiền tệ của giỏ**. Hiện chạy đúng chỉ vì giỏ luôn là USD. Nếu giỏ hiển thị VND, PayPal sẽ nhận số VND nhưng ghi là USD. Phải sửa trước khi bật hiển thị VND.
- **Đơn hàng:**
  - #1-#3 là đơn thử (yopmail, `moneytransfer`, pending): `grand_total = 20.000.000`, `order_currency_code = USD`, `base_currency_code = VND`. Tạo hồi base còn là VND.
  - #4-#7 là đơn giá 0. #8 là đơn PayPal 1,50 USD (USD/USD).
- **Gói AI:** giá USD (Pro 9, Studio 29), thanh toán bằng PayPal Subscriptions. Gói được tạo trong PayPal theo USD.

## Đề xuất giải pháp (chủ dự án chọn phương án B ngày 03/12/2026)

**Phương án A (khuyến nghị, đúng với quyết định ban đầu của task):** VND là tiền tệ gốc; PayPal quy đổi sang USD lúc thanh toán.

1. **Giá gốc:** đổi `base_currency` của channel sang VND (`decimal = 0`). Giá sản phẩm lưu bằng VND, làm tròn kiểu bán lẻ (xem bảng). Có backup DB và chạy thử trước (`--dry-run`).
2. **Tỷ giá:** một tỷ giá cố định trong `currency_exchange_rates` (VND sang USD), ví dụ 1 USD = 25.000 ₫. Chủ dự án tự cập nhật (hằng tháng hoặc khi lệch nhiều). Không tự động lấy tỷ giá, để đối soát dễ.
3. **PayPal:** số tiền USD = tổng tiền gốc VND ÷ tỷ giá, làm tròn 2 số lẻ; từng dòng sản phẩm quy đổi cùng cách, dòng cuối nhận phần chênh làm tròn. Lưu số USD đã trả và tỷ giá vào `order_payment.additional` để đối soát. Trang thanh toán ghi rõ "Thanh toán qua PayPal: $9,96 (1 USD = 25.000 ₫)".
4. **Hiển thị:**
   - Tiếng Việt: giá VND (249.000 ₫).
   - Tiếng Anh và tiếng Đức: VND kèm "≈ $9.96", hoặc chỉ USD (chủ dự án chọn).
   - Thay `format_usd()` bằng helper định dạng theo tiền tệ; Schema.org ghi VND.
5. **Gói AI:** giữ USD vì PayPal Subscriptions đã tạo theo USD. Trang tiếng Việt thêm dòng "≈ 225.000 ₫/tháng".
6. **Dữ liệu cũ:**
   - Đơn #1-#3 (thử): giữ nguyên, đã bị loại khỏi báo cáo (T-005).
   - Đơn #8: giữ USD.
   - `display_price_usd` được tính lại từ giá VND, để bộ lọc giá trang chủ vẫn đúng.
7. **Cổng thanh toán Việt Nam sau này** (VNPay, MoMo...) nhận thẳng VND, không cần quy đổi (T-102).

Bảng giá đề xuất (tỷ giá 25.000, làm tròn về số kết thúc bằng 9.000 ₫):

| USD hiện tại | Số sản phẩm | VND đề xuất | PayPal thu (USD) |
|---|---|---|---|
| 0 | 6 | 0 (miễn phí) | không qua PayPal |
| 4,99 | 5 | 129.000 ₫ | 5,16 |
| 9,99 | 14 | 249.000 ₫ | 9,96 |
| 19,99 | 7 | 499.000 ₫ | 19,96 |
| 29,99 | 14 | 749.000 ₫ | 29,96 |
| 39,99 | 4 | 999.000 ₫ | 39,96 |
| 49,99 | 4 | 1.249.000 ₫ | 49,96 |
| 59,99 | 3 | 1.499.000 ₫ | 59,96 |
| 79,99 | 5 | 1.999.000 ₫ | 79,96 |

(Số sản phẩm đếm theo locale vi, gồm cả sản phẩm đang tắt. Ngoài ra có 13 sản phẩm id 115-127 không có tên và giá ở locale vi; cần kiểm tra riêng, không tự đổi.)

**Phương án B:** giữ USD làm gốc, chỉ hiển thị VND theo tỷ giá. Ít thay đổi dữ liệu hơn, nhưng giá VND sẽ lẻ (9,99 USD thành 249.750 ₫), doanh thu vẫn tính bằng USD, và cổng thanh toán Việt Nam sau này phải quy đổi ngược.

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

## Kết quả (03/12/2026): phương án B

Quyết định: USD là tiền tệ gốc và là tiền tệ duy nhất dùng để thanh toán (giá, giỏ, đơn, email, PayPal, thu nhập seller). VND chỉ để hiển thị cho khách tiếng Việt, quy đổi theo một tỷ giá cố định. Các mục "Việc cần làm" và "Tiêu chí nghiệm thu" ở trên viết cho phương án A, nên không áp dụng nguyên văn; dưới đây là phần đã làm theo B.

Đã làm:

- **Cấu hình tiền tệ** (migration `2026_12_03_200000_currency_usd_base_vnd_display`, đã backup DB trước):
  - VND `decimal = 0`.
  - Tỷ giá 1 USD = 25.000 ₫ trong `currency_exchange_rates`.
  - Bỏ VND khỏi `channel_currencies`, nên phiên mua hàng không thể tạo giỏ hoặc đơn VND (kể cả `?currency=VND`). Dòng VND trong `currencies` vẫn giữ để định dạng và quy đổi.
- **Đổi tỷ giá:** `php artisan currency:rate` (xem) và `php artisan currency:rate 25400` (đặt, chặn giá trị ngoài 10.000-100.000). Giá trên web đổi ngay, không cần xóa cache.
- **Hiển thị:**
  - `config/pricing.php`: vi hiển thị VND, en/de hiển thị USD.
  - Helper mới trong `app/Helpers/price.php`: `format_price()`, `format_price_charged()`, `usd_to_display()`, `display_currency()`.
  - Áp dụng cho thẻ source game, trang chi tiết (giá, giá dự kiến, sản phẩm liên quan, nút "Mua ngay", thanh mua dính đáy), seller profile, collection.
  - Trang chi tiết tiếng Việt có dòng "Thanh toán $9.99 (USD) qua PayPal. Giá VND quy đổi theo tỷ giá, chỉ để tham khảo."
  - Giỏ hàng và trang thanh toán có ghi chú dưới tổng tiền (hook `grand_total.after`): "Giá VND quy đổi theo tỷ giá 1 USD = 25.000 ₫, chỉ để tham khảo. Thanh toán bằng USD."
  - Bảng giá gói AI tiếng Việt có thêm "≈ 225.000 ₫/tháng".
  - Schema.org và Open Graph vẫn ghi `USD`, đúng với số tiền thật sự bị tính.
- **Sửa 2 lỗi hiển thị đang có trên production:**
  - Trang chủ in giá USD kèm chữ "đ": $9,99 hiện thành "10đ". Nay hiện 249.750 ₫ (vi) hoặc $9.99 (en).
  - Danh sách sản phẩm của seller bị lỗi tương tự.
- **Sửa lỗi nhập giá của seller:**
  - Form tạo và sửa sản phẩm ghi "Giá (VNĐ)" nhưng giá được lưu là USD; ô nhập không cho số lẻ. Seller nhập 249000 sẽ tạo sản phẩm $249.000.
  - Nay ghi "Giá (USD)", có `step="0.01"` và hướng dẫn.
  - Thêm `max:10000` vào validation giá của `SellerProductController` và `Api/ProductManageController`.
- **PayPal** (`SmartButtonController`): số tiền lấy từ `base_*` của giỏ (USD) thay cho số theo tiền tệ hiển thị. Thêm hàm `usd()`: nếu sau này base đổi khác USD thì quy đổi bằng tỷ giá USD. Hiện base là USD nên số tiền PayPal không đổi so với trước.
- **Thu nhập seller** (`SourceGameEarning::createFromOrder`): dùng `base_total`.
- **Báo cáo tuần** (`FunnelReportService`, `weekly.sql`): doanh thu tính bằng `base_grand_total` và `base_currency_code`.

Kiểm tra:

- **Payload PayPal:** dựng giỏ giả có số hiển thị 249.750 / 25.000 và số gốc 9,99 / 1,00, gọi `buildRequestBody()` thật, không gọi PayPal.
  - `currency_code` là USD; tổng 8,99; `item_total` 9,99; chiết khấu 1,00; đơn giá dòng 9,99 USD.
  - Không có số VND nào lọt vào payload.
- **Cấu hình:** base là USD; VND không chọn được cho phiên. `format_price` ra 249.750 ₫ (khoảng trắng không ngắt dòng trước ₫) và kèm $9.99 cho vi; ra $9.99 cho en và de.
- **HTTP thật:**
  - Trang chủ vi: 249.750 ₫ và 124.750 ₫; en: $9.99 và $4.99.
  - Trang chi tiết vi có giá VND kèm dòng ghi chú thanh toán USD; en: $9.99.
  - `/ai-tools` vi: ≈ 225.000 ₫/tháng và ≈ 725.000 ₫/tháng.
  - Đổi tỷ giá sang 26.000 thì trang chủ hiện 259.740 ₫ ngay, rồi đã đặt lại 25.000.
- **Ghi chú ở giỏ và thanh toán** render đúng cho vi, không hiện cho en. `smoke-check.sh` đạt.

Chưa kiểm tra được và cần theo dõi:

- Chưa thanh toán PayPal thật (không có môi trường sandbox). Khi có đơn PayPal thật tiếp theo, đối chiếu số USD trên PayPal với `orders.base_grand_total`. Lỗi sẽ hiện ở `storage/logs` (capture đã có log chi tiết từ commit `8d10e96`).
- Đơn thử #1-#3 (base VND) giữ nguyên, đã bị loại khỏi báo cáo. Đơn #8 (1,50 USD) đúng.
- 13 sản phẩm id 115-127 không có tên và giá ở locale vi; chưa xử lý, chờ chủ dự án.
- Khi thêm cổng thanh toán Việt Nam (T-102): cổng đó cần nhận VND, nên quy đổi số tiền gốc USD sang VND bằng `currency:rate` lúc tạo giao dịch và lưu tỷ giá vào đơn.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
