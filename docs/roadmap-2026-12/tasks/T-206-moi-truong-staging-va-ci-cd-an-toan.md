# T-206: Môi trường staging và CI/CD an toàn

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 2 (tuần 6-14): Nâng nền tảng và giảm nợ kỹ thuật |
| Ưu tiên | P1 |
| Team gợi ý | DevOps |
| Ước lượng | 5 người-ngày (ước lượng thô) |
| Phụ thuộc | [T-006](T-006-sua-trung-ten-route-lamgame-ai-subscribe-de-rout.md) |
| Trạng thái | Chưa bắt đầu |
| Người nhận | (điền khi giao việc) |

## Mục tiêu

Mọi thay đổi chạy qua staging và deploy có kiểm tra, có thể quay lại.

## Bối cảnh và bằng chứng

- Hiện merge vào `main` thì CI chạy rồi `deploy.yml` SSH vào server chạy `git pull`, `composer install --no-dev`, `npm ci`, `npm run build`, `migrate --force`, xóa/nạp cache, `docker restart lg-php`. Không có staging và không có bước kiểm tra sau deploy.
- Bước `route:cache` đang lỗi (T-006) nhưng deploy vẫn tiếp tục.
- OPcache production đặt `validate_timestamps=0` nên bắt buộc restart/reload php-fpm sau mỗi deploy (deploy.yml đã có `docker restart lg-php`).
- Một lần push lên `main` kích hoạt deploy tự động cho lamgame.
- **Cập nhật 02/12/2026:** CI/CD của lamgame hiện **không build thành công** và đang tạm bỏ qua. Mọi thay đổi lên production đi qua `runbooks/MANUAL-BUILD.md`. Chưa xác định nguyên nhân lỗi vì không xem được log Actions từ máy chủ; nghi vấn chính là bước `route:cache` (T-006) và test CI.
- `deploy.yml` chỉ chạy `npm run build`, tức chỉ tạo `public/build`. Bundle theme shop `public/themes/shop/emsaigon/build` (gồm ứng dụng Vue của Bagisto Shop) và `themes/admin/default/build` được commit tay (lần cuối 03/04 và 24/02/2026). SCSS theme đã đổi ở commit `4dd1566` (22/05/2026) nhưng chưa được build vào bundle. Cấu hình gốc `vite.config.js` (3 plugin Laravel) chỉ xuất `public/build`, và bản thử với cấu hình tối giản không tái tạo được bundle theme.

## Việc cần làm

- [ ] Dựng staging: một stack Docker riêng (có thể trên cùng máy với port và domain khác, DB riêng, dữ liệu mẫu đã ẩn danh).
- [ ] Quy trình nhánh: `feature/*` vào `develop` (deploy staging), `develop` vào `main` qua pull request đã duyệt (deploy production).
- [ ] Sửa `deploy.yml`: dừng khi lệnh lỗi (`set -e`), chạy `migrate --force` có sao lưu DB trước (dùng `scripts/backup-db.sh`), kiểm tra health (`curl` trang chủ, `api/banners`) sau deploy và tự quay lại nếu lỗi.
- [ ] Dùng `docker compose up -d --no-deps php` thay vì chỉ `restart` khi image đổi, kèm `nginx -s reload` (hoặc xong T-011).
- [ ] Ghi tag phiên bản mỗi lần deploy để dễ quay lại.
- [ ] Đọc log lần chạy lỗi gần nhất của `CI - Test & Build` và `CD - Deploy to Production` trên GitHub, ghi nguyên nhân gốc và cách sửa vào PR. Bật lại hai workflow khi sửa xong.
- [ ] Quyết định cách build bundle theme shop và admin: tìm cấu hình build của package Shop/Admin, đưa vào một script `npm run build:themes` hoặc vào pipeline. So sánh trực quan các trang đăng ký, tìm kiếm, thanh toán trước và sau khi thay bundle.
- [ ] Tài liệu hóa quy trình trong `docs/roadmap-2026-12/runbooks/DEPLOY.md`.

## Tiêu chí nghiệm thu

- [ ] Hai workflow `CI - Test & Build` và `CD - Deploy to Production` chạy xanh trở lại, và thay thế được `runbooks/MANUAL-BUILD.md`.
- [ ] Một thay đổi thử đi qua staging và production bằng pull request, deploy tự kiểm tra health.
- [ ] Thử một deploy lỗi có chủ đích và quay lại thành công.
- [ ] Branch protection cho `main` bật.

## Rủi ro và lưu ý

- Staging dùng chung tài nguyên máy chủ đang thiếu RAM (đang dùng swap). Cần đánh giá tài nguyên (T-207) hoặc đặt staging ở máy khác.

## Tham chiếu trong repo

- `docs/roadmap-2026-12/runbooks/MANUAL-BUILD.md`
- `.github/workflows/deploy.yml`
- `.github/workflows/ci.yml`
- `scripts/backup-db.sh`

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
