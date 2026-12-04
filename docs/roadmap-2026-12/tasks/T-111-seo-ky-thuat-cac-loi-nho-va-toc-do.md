# T-111: SEO kỹ thuật: các lỗi nhỏ và tốc độ

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P1 |
| Team gợi ý | Frontend + SEO |
| Ước lượng | 2 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Đang làm (bắt đầu 03/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Loại bỏ các lỗi kỹ thuật dễ sửa đang làm giảm chất lượng index và trải nghiệm.

## Bối cảnh và bằng chứng

- `/favicon-16x16.png` và `/favicon-32x32.png` trả 404 (được tham chiếu trong `resources/views/layouts/master.blade.php` và `master-v2.blade.php`; `public/` chỉ có `favicon.ico` và `favicon.svg`).
- `/khoa-hoc` trả 404 vì chỉ có route `khoa-hoc/{slug}`.
- HTML trang chủ khoảng 96 KB, không được Cloudflare cache (`cache-control: no-cache, private`).
- Máy chủ gốc phản hồi các trang chính trong khoảng 0,1-0,15 giây (đo ngày 02/12/2026).

## Quyết định của chủ dự án (03/12/2026)

1. Làm phần favicon.
2. `/khoa-hoc`: chức năng khóa học không còn, chuyển hướng 301.
3. Cache HTML: chủ dự án tự bật Cloudflare Cache Rule sau (task này chỉ ghi hướng dẫn).
4. Tối ưu tốc độ 5 trang chính.
5. Rà Search Console: chuyển sang task sau (T-110).

## Việc cần làm

- [ ] Tạo hai file favicon PNG từ `public/favicon.svg` (hoặc bỏ thẻ link).
- [ ] Thêm trang danh mục cho `/khoa-hoc` hoặc redirect về trang liên quan.
- [ ] Cache HTML cho khách chưa đăng nhập: Cloudflare Cache Rule bỏ qua khi có cookie `lamgame_session`/`XSRF-TOKEN` hoặc dùng `spatie/laravel-responsecache` (đã cài). Kiểm thử kỹ các trang có CSRF token.
- [ ] Chạy PageSpeed Insights và Lighthouse cho 5 trang chính (trang chủ, danh mục source game, chi tiết sản phẩm, blog, AI tools); xử lý ảnh (WebP, kích thước, lazy load), JS/CSS không dùng.
- [ ] Rà soát cảnh báo Search Console: Coverage, Core Web Vitals, Mobile Usability.

## Tiêu chí nghiệm thu

- [ ] Không còn 404 cho favicon và các URL nội bộ chính.
- [ ] LCP dưới 2,5 giây trên mobile cho 5 trang chính (đo bằng PageSpeed).
- [ ] HTML trang chủ được cache ở edge cho khách ẩn danh và không làm lộ nội dung cá nhân.

## Rủi ro và lưu ý

- Cache HTML sai cách có thể lộ nội dung của người dùng đã đăng nhập hoặc làm hỏng CSRF. Có test và kiểm tra thủ công kỹ.

## Tham chiếu trong repo

- `resources/views/layouts/master.blade.php`
- `resources/views/layouts/master-v2.blade.php`
- `config/responsecache.php`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
