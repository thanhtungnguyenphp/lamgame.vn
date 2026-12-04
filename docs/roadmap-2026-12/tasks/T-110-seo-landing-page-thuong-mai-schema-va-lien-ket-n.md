# T-110: SEO: landing page thương mại, schema và liên kết nội bộ

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | SEO + Frontend |
| Ước lượng | 6 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-106](T-106-chon-san-pham-chu-luc-dinh-gia-va-goi-bundle.md) |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Tăng lượt hiển thị và click từ Google cho các từ khóa có ý định mua source game và công cụ AI cho game dev.

## Bối cảnh và bằng chứng

- Có 225 bài blog và hệ thống sitemap, push index (Google, IndexNow) tự động. Nội dung nhiều nhưng chưa hướng vào bán sản phẩm.
- Chưa có đo đạc chính thức theo từ khóa (cần Search Console, xem T-005).

## Việc cần làm

- [ ] Nghiên cứu từ khóa: nhóm có ý định mua (ví dụ 'mua source game unity', 'source game 2d', 'template game hyper casual') và nhóm AI cho game dev. Lập bảng từ khóa, độ khó, trang đích.
- [ ] Tạo landing page cho 10-15 từ khóa tốt nhất (dùng `LandingPage` hoặc trang danh mục), mỗi trang có nội dung riêng, không trùng lặp.
- [ ] Thêm JSON-LD `Product`, `Offer`, `AggregateRating` (dựa trên `SourceGameReview`), `FAQPage`, `BreadcrumbList` (đã có thư viện breadcrumbs).
- [ ] Liên kết nội bộ: từ 225 bài blog có lượt xem cao, chèn khối gợi ý sản phẩm liên quan và CTA. Dùng tag và danh mục để tự động hóa.
- [ ] Theo dõi theo tuần: lượt hiển thị, click, vị trí trung bình cho nhóm từ khóa mục tiêu; cập nhật nội dung các trang tụt hạng.
- [ ] Giữ AdSense có kiểm soát (consent đã có) và đo ảnh hưởng đến tốc độ.

- [ ] Rà soát cảnh báo Search Console: Coverage, Core Web Vitals, Mobile Usability (chuyển từ T-111 ngày 04/12/2026; chủ dự án đang quản lý Search Console).
- [ ] Thêm `/ai-tools` vào sitemap (chưa từng có; chuyển từ T-017).

## Tiêu chí nghiệm thu

- [ ] 15 landing page đã xuất bản và được index (kiểm tra bằng Search Console).
- [ ] Rich result `Product` hợp lệ trong công cụ Rich Results Test.
- [ ] Click từ Google đến nhóm trang thương mại tăng so với 4 tuần trước (ghi số đầu kỳ ở tuần đầu).

## Rủi ro và lưu ý

- SEO cần thời gian để thấy kết quả (thường 4-12 tuần). Đặt kỳ vọng theo hướng chỉ số dẫn dắt (index, hiển thị) trước.

## Tham chiếu trong repo

- `docs/seo/`
- `app/Console/Commands/GenerateSitemap.php`
- `app/Models/LandingPage.php`
- `app/Models/SourceGameReview.php`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
