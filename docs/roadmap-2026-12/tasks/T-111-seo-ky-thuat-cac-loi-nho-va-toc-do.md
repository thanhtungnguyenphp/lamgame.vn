# T-111: SEO kỹ thuật: các lỗi nhỏ và tốc độ

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P1 |
| Team gợi ý | Frontend + SEO |
| Ước lượng | 2 người-ngày (ước lượng thô) |
| Phụ thuộc | Không |
| Trạng thái | Xong phần sửa lỗi và tối ưu (04/12/2026); LCP 3 trang dùng layout cũ còn 2,6-4,1 s, xem "Còn lại" |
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

- [x] Tạo hai file favicon PNG từ `public/favicon.svg` (hoặc bỏ thẻ link).
- [x] `/khoa-hoc`: redirect 301 (chủ dự án: chức năng không còn).
- [ ] (Chủ dự án tự làm, xem lưu ý ở "Kết quả") Cache HTML cho khách chưa đăng nhập: Cloudflare Cache Rule bỏ qua khi có cookie `lamgame_session`/`XSRF-TOKEN` hoặc dùng `spatie/laravel-responsecache` (đã cài). Kiểm thử kỹ các trang có CSRF token.
- [x] Chạy PageSpeed Insights và Lighthouse cho 5 trang chính (trang chủ, danh mục source game, chi tiết sản phẩm, blog, AI tools); xử lý ảnh (WebP, kích thước, lazy load), JS/CSS không dùng.
- [ ] Rà soát cảnh báo Search Console: chuyển sang T-110 (chủ dự án).

## Tiêu chí nghiệm thu

- [x] Không còn 404 cho favicon và các URL nội bộ chính.
- [ ] LCP dưới 2,5 giây trên mobile cho 5 trang chính. Đạt ở trang chủ (2,3 s) và gần đạt ở `/ai-tools` (2,5-2,8 s); `/source-game`, chi tiết sản phẩm, `/blog` còn 2,6-4,1 s.
- [ ] HTML trang chủ được cache ở edge cho khách ẩn danh và không làm lộ nội dung cá nhân.

## Rủi ro và lưu ý

- Cache HTML sai cách có thể lộ nội dung của người dùng đã đăng nhập hoặc làm hỏng CSRF. Có test và kiểm tra thủ công kỹ.

## Tham chiếu trong repo

- `resources/views/layouts/master.blade.php`
- `resources/views/layouts/master-v2.blade.php`
- `config/responsecache.php`

## Kết quả (04/12/2026)

### Đã làm

- **Favicon:**
  - `public/favicon.ico` ở gốc là file **0 byte** (trả 200 nhưng rỗng), trong khi Google lấy favicon cho kết quả tìm kiếm từ `/favicon.ico`. `/favicon-16x16.png` và `/favicon-32x32.png` trả 404.
  - Đã chép bộ favicon thương hiệu từ `public/assets/logos/favicon/` ra gốc. `layouts/master-v2` dùng cùng đường dẫn với `layouts/master`.
  - Cloudflare còn giữ bản `/favicon.ico` rỗng trong cache (`max-age=14400`): tự hết sau tối đa 4 giờ, hoặc chủ dự án chọn Purge cho URL này.
- **`/khoa-hoc`** (chủ dự án: chức năng không còn):
  - Trong `SeoMetaRobots` (middleware toàn cục, chạy cả với URL 404): `/khoa-hoc` và `/khoa-hoc/*` chuyển 301 về `/learn`; `/khoa-hoc/unity` về `/learn/unity`; `/khoa-hoc/godot` về `/learn/godot`.
  - Các redirect sang tag blog có sẵn (unreal, csharp, game-design, mobile, 3d-game, 2d-game) giữ nguyên.
  - Link nội bộ ở `/source-game` trỏ thẳng đích mới, không qua redirect. Sitemap không có URL `/khoa-hoc`.
- **CLS (bố cục nhảy), lỗi lớn nhất:**
  - Menu mobile và hộp tìm kiếm của header v2 (Alpine `x-show`) thiếu `x-cloak`. `layouts/master` cũng không có rule `[x-cloak]{display:none}`.
  - Ở lần vẽ đầu tiên, header cao khoảng 490 px (có cả menu mobile) cho tới khi Alpine chạy, đẩy toàn bộ `<main>` xuống. CLS 0,51-0,58 trên mobile.
  - Đã thêm `x-cloak` và rule CSS vào cả 2 layout. CLS còn 0-0,014 (`/ai-tools` 0,1 do lúc đổi font).
- **Ảnh bìa blog:**
  - Lệnh mới `php artisan images:optimize-blog-covers` (`--dry-run`, `--max-width=1600`, `--quality=82`, `--min-kb=300`): tạo bản WebP thu nhỏ cạnh file gốc rồi đổi `blogs.src`. File gốc giữ lại để link trong bài vẫn chạy.
  - Đã chạy cho 9 ảnh PNG: **23,2 MB còn 2 MB** (mỗi ảnh 112-312 KB).
  - Bản sao lưu cột `src` trước khi đổi: `/root/lamgame-cleanup-2026-12-02/T-111/blog-src-before.json`.
- **Ưu tiên tải ảnh LCP:**
  - `/blog`: ảnh nổi bật và 2 thẻ đầu không còn `loading="lazy"`, thêm `fetchpriority="high"`.
  - Ảnh chính trang chi tiết và ảnh hero trang chủ có `fetchpriority="high"`.
- **Font:** `layouts/master-v2` (trang chủ) tải Google Fonts không chặn hiển thị (`preload` + `onload`), giống `layouts/master`.
- **Firebase:** script thông báo đẩy (khoảng 30 KB) chỉ còn nạp cho khách đã đăng nhập. Khách chưa đăng nhập tải về mà không dùng.

### Đo bằng Lighthouse 12 (mobile, mô phỏng 4G chậm, chạy trên máy chủ vì API PageSpeed hết hạn mức ngày)

| Trang | Trước: điểm, LCP, CLS | Sau (2 lần đo): điểm, LCP, CLS |
|---|---|---|
| `/` | 60, 3,8 s, 0,51 | **91-93, 2,3 s, 0,014** |
| `/source-game` | 78, 3,7 s, 0 | 80-89, 2,6-3,8 s, 0 |
| `/source-game/tower-defense-complete` | 45, 4,4 s, 0,58 | 65-85, 3,0-3,2 s, 0 |
| `/blog` | 57, 4,6 s, 0,58 | 76-79, 3,8-4,1 s, 0,006 |
| `/ai-tools` | 94, 2,3 s, 0 | 77-94, 2,5-2,8 s, 0,1 |

Kiểm tra giao diện (Chrome mobile 375 px): menu mobile ẩn lúc tải và mở được khi bấm (10 link); Ctrl+K mở hộp tìm kiếm; favicon đúng; không lỗi JS; `smoke-check.sh` đạt.

### Còn lại

- **LCP của 3 trang dùng `layouts/master` còn 2,6-4,1 s.** Lý do:
  - Trước lần vẽ đầu tiên, trình duyệt phải tải 7 file CSS: Font Awesome từ CDN, `redesign-bundle`, `homepage-v2.css`, `lamgame-homepage.css`, `pagination.css` và CSS riêng của trang.
  - TTFB khoảng 470 ms do HTML không được cache.
  - Hướng làm tiếp: gộp hoặc inline CSS cần cho lần vẽ đầu, tự host font Inter, cắt Font Awesome còn các icon dùng thật. Rủi ro vỡ giao diện cao hơn, nên làm thành task riêng có so sánh ảnh chụp.
- **Cache HTML ở Cloudflare** (chủ dự án tự bật). Lưu ý:
  - Laravel đặt cookie `lamgame_session` và `XSRF-TOKEN` cho **mọi** khách ngay lượt đầu, kể cả khách chưa đăng nhập.
  - Cloudflare không cache response có `Set-Cookie`. Nếu ép cache, phiên và CSRF token của một người sẽ bị phát cho người khác: lộ dữ liệu và form lỗi 419.
  - Vì vậy chỉ bật Cache Rule thì không có tác dụng an toàn. Muốn cache được cần sửa phía web trước: không tạo phiên cho khách chưa đăng nhập ở các trang công khai, và lấy CSRF token bằng JS khi gửi form.
  - Đề xuất làm việc này trong một task riêng trước khi bật rule.
- **Search Console:** chuyển sang T-110.
- **13 sản phẩm id 115-127** không có tên và giá ở locale vi: chờ chủ dự án cho biết.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
