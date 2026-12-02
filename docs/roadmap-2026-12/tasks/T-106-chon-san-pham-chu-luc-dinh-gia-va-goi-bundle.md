# T-106: Chọn sản phẩm chủ lực, định giá và gói bundle

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Product + SEO |
| Ước lượng | 5 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Có 10-20 sản phẩm chủ lực với giá, mô tả và trang riêng, thay vì 75 sản phẩm đồng đều.

## Bối cảnh và bằng chứng

- Có 75 sản phẩm. Nhiều game có giá 0 (đơn #4-#7 đều 0 đồng). Chỉ 1 đơn trả tiền: 'Phòng Thủ' 1,50 USD.
- Mới 1 seller (`source_game_sellers`). Có model `LandingPage` và admin CRUD để tạo trang riêng.
- Danh mục là nguồn doanh thu chính của marketplace nên cần chọn lọc, không dàn trải.

## Việc cần làm

- [ ] Phân tích dữ liệu: sản phẩm nào được xem nhiều nhất (Search Console, GA4 sau T-005), sản phẩm nào có chất lượng và demo tốt.
- [ ] Chọn 10-20 sản phẩm chủ lực. Định giá theo 3 mức (cơ bản, đầy đủ source + tài liệu, bundle). Quyết định chính sách miễn phí (ví dụ giữ một số game miễn phí làm mồi thu email).
- [ ] Làm trang bán hàng cho từng sản phẩm chủ lực: ảnh, video, tính năng, yêu cầu kỹ thuật, FAQ, đánh giá.
- [ ] Tạo 2-3 bundle (ví dụ 'Combo 5 game Unity').
- [ ] Gắn các sản phẩm còn lại vào danh mục phụ, không đưa lên trang chủ.
- [ ] Đo kết quả sau 2 tuần bằng phễu của T-005 và điều chỉnh giá.

## Tiêu chí nghiệm thu

- [ ] Trang chủ và danh mục ưu tiên 10-20 sản phẩm chủ lực.
- [ ] Mỗi sản phẩm chủ lực có đủ nội dung theo mẫu và có demo (T-105).
- [ ] Có ít nhất 2 bundle đang bán.

## Rủi ro và lưu ý

- Định giá cần người hiểu thị trường source game. Lấy so sánh từ Unity Asset Store, CodeCanyon.

## Tham chiếu trong repo

- `app/Models/LandingPage.php`
- `docs/revenue/SOURCE_GAME_REVENUE_CATALOG.md`
- `docs/source-game/`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
