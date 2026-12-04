# Danh sách task

Nguồn dữ liệu: các số liệu lấy ngày 02/12/2026 (xem [00-ASSESSMENT.md](00-ASSESSMENT.md)). Ước lượng tính bằng người-ngày, thô, cần team nhận việc xác nhận lại.

Cột Team là gợi ý. File `tasks.csv` cùng thư mục dùng để nhập vào Jira, Trello hoặc Linear.


## Tiến độ (cập nhật 03/12/2026)

| Chỉ số | Giá trị |
|---|---|
| Task xong | 17 trên 42 (T-001, T-002, T-004, T-006, T-011, T-012, T-013, T-014, T-015, T-016, T-017, T-018, T-019, T-020, T-101, T-103, T-111), 29 trên 153,5 người-ngày |
| Task đang làm | 3 (T-108: chờ 1 thanh toán thật; T-005: chờ 2 báo cáo tuần; T-003: còn Turnstile và theo dõi tới 09/12/2026) |
| Task chưa bắt đầu | 20 |
| Task tạm hoãn hoặc chờ | 2 (T-007 tạm hoãn; T-102 chờ chủ dự án chọn cổng) |

**Đã xong:** [T-013](tasks/T-013-xoa-tai-khoan-admin-yopmail.md) (xóa 4 admin yopmail và 111 token), [T-002](tasks/T-002-cap-nhat-cac-goi-php-co-lo-hong-bao-mat.md) (91 advisory còn 16 trên production, 0 critical; Laravel 11.57.2), [T-012](tasks/T-012-loi-csrf-het-han-hien-thi-trang-500.md) (CSRF hết hạn không còn hiện trang 500), [T-006](tasks/T-006-sua-trung-ten-route-lamgame-ai-subscribe-de-rout.md) (`route:cache` chạy được và đang bật trên production), [T-001](tasks/T-001-va-lo-hong-xoa-banner-khong-can-dang-nhap.md) (vá xóa banner không cần đăng nhập; còn 2 mục theo dõi: xác nhận người gọi và test tự động chạy ở T-201) và [T-011](tasks/T-011-nginx-tu-phan-giai-lai-ip-cua-container-php.md) (nginx tự phân giải lại IP container). Đo nghiệm thu: recreate `lg-php` trong lúc gọi mỗi 0,5 giây cho 0 lỗi trên 135 request.

**Đang theo dõi:** [T-003](tasks/T-003-chan-bot-dang-ky-tai-khoan.md) (chống bot đăng ký): mã đã chạy trên production, đã gộp về một luồng đăng ký. Đã xóa 77 tài khoản bot (`customers` còn 88). Còn khóa Turnstile (chờ chủ dự án) và theo dõi tới 09/12/2026.

**Cảnh báo bảo mật (02/12/2026):** `POST /api/auth/register` công khai từng tạo tài khoản **Administrator toàn quyền**. Đã tắt (commit `11890b7`). 4 tài khoản Administrator dùng email yopmail đã xóa ở [T-013](tasks/T-013-xoa-tai-khoan-admin-yopmail.md), cùng 111 token Sanctum (15 của chúng, 96 mồ côi).

**AI chạy lại (02/12/2026):** [T-004](tasks/T-004-sua-ai-tools-chay-duoc-tu-dau-den-cuoi.md) và [T-014](tasks/T-014-tich-hop-openrouter-chon-model-theo-goi.md): AI Tools và AI Chat chạy qua OpenRouter, chuỗi model theo gói (free trước, nâng cao sau), tự kích hoạt gói Free. Tài liệu: [docs/ai/README.md](../ai/README.md).

**Có sẵn một phần, chưa tính là xong:**
- T-007 (**tạm hoãn** 02/12/2026): đã có backup DB hằng ngày nhưng cùng ổ đĩa với dữ liệu; chưa có bản ngoài máy, chưa backup `storage/app`, chưa có quy trình khôi phục đã diễn tập.
- T-008: các cổng Redis, Meilisearch, Mailpit, Soketi và web 49171 đã bind `127.0.0.1`; còn lại credentials, mật khẩu DB, Redis và cổng 8100 của `lg-ohha-ai`.
- T-009, T-010: chưa làm (đã giải quyết `scheduler.log` bằng logrotate, không thuộc phạm vi hai task này).

**Việc hạ tầng và build đã làm ngoài danh sách task** (xem [01-OPERATIONS-CHANGELOG.md](01-OPERATIONS-CHANGELOG.md) và [runbooks/MANUAL-BUILD.md](runbooks/MANUAL-BUILD.md)): dọn file rác và backup, tối ưu OPcache và php-fpm, nginx (gzip, cache, redirect), logrotate, backup DB hằng ngày, dọn Docker hằng tuần, dựng lại image `lamgamevn_php`, build thủ công 02/12/2026 (Vite `public/build`, cache Laravel, restart PHP).

**Chưa build:** bundle theme shop `emsaigon` và admin (ngoài pipeline, xem T-206). `route:cache` đã bật từ T-006.

**Lưu ý:** CI/CD của lamgame chưa build thành công và đang tạm bỏ qua. Mọi thay đổi lên production đi qua [runbooks/MANUAL-BUILD.md](runbooks/MANUAL-BUILD.md). Khi push commit trong thời gian này, thêm `[skip ci]` vào message.

## Giai đoạn 0 (tuần 1): Dừng rủi ro và có số đo

Tổng ước lượng: 18 người-ngày.

| ID | Task | Ưu tiên | Team gợi ý | Ước lượng | Phụ thuộc | Trạng thái |
|---|---|---|---|---|---|---|
| [T-001](tasks/T-001-va-lo-hong-xoa-banner-khong-can-dang-nhap.md) | Vá lỗ hổng xóa banner không cần đăng nhập | P0 | Backend | 0,5 | - | Xong phần vá, còn 2 mục theo dõi |
| [T-002](tasks/T-002-cap-nhat-cac-goi-php-co-lo-hong-bao-mat.md) | Cập nhật các gói PHP có lỗ hổng bảo mật | P0 | Backend | 3 | - | Xong đợt 1 (còn 4 gói cần đổi constraint) |
| [T-003](tasks/T-003-chan-bot-dang-ky-tai-khoan.md) | Chặn bot đăng ký tài khoản | P0 | Backend + Frontend | 2 | - | Mã và dọn dữ liệu xong, còn Turnstile và theo dõi tới 09/12 |
| [T-004](tasks/T-004-sua-ai-tools-chay-duoc-tu-dau-den-cuoi.md) | Sửa AI Tools chạy được từ đầu đến cuối | P0 | Backend | 3 | - | Xong (02/12/2026), qua OpenRouter |
| [T-005](tasks/T-005-do-luong-doanh-thu-va-pheu-chuyen-doi.md) | Đo lường doanh thu và phễu chuyển đổi | P0 | Backend + Product | 3 | - | Code xong, chờ 2 báo cáo tuần (08/12, 15/12) |
| [T-006](tasks/T-006-sua-trung-ten-route-lamgame-ai-subscribe-de-rout.md) | Sửa trùng tên route `lamgame.ai-subscribe` để `route:cache` chạy được | P1 | Backend | 0,5 | - | Xong (02/12/2026) |
| [T-007](tasks/T-007-backup-ra-ngoai-may-va-quy-trinh-khoi-phuc.md) | Backup ra ngoài máy và quy trình khôi phục | P0 | DevOps | 1,5 | - | Tạm hoãn |
| [T-008](tasks/T-008-bao-mat-secrets-va-cac-cong-dich-vu.md) | Bảo mật secrets và các cổng dịch vụ | P1 | DevOps | 1,5 | - | Chưa bắt đầu |
| [T-009](tasks/T-009-don-failed-jobs-va-giam-sat-hang-doi.md) | Dọn `failed_jobs` và giám sát hàng đợi | P2 | Backend | 0,5 | - | Chưa bắt đầu |
| [T-010](tasks/T-010-gon-scheduler-bo-inspire-giam-tan-suat-the-thao.md) | Gọn scheduler: bỏ `inspire`, giảm tần suất thể thao và xổ số | P2 | Backend | 1 | - | Chưa bắt đầu |
| [T-011](tasks/T-011-nginx-tu-phan-giai-lai-ip-cua-container-php.md) | nginx tự phân giải lại IP của container PHP | P2 | DevOps | 0,5 | - | Xong (02/12/2026) |
| [T-012](tasks/T-012-loi-csrf-het-han-hien-thi-trang-500.md) | Lỗi CSRF hết hạn hiển thị trang 500 | P1 | Backend | 0,5 | - | Xong (02/12/2026) |
| [T-013](tasks/T-013-xoa-tai-khoan-admin-yopmail.md) | Xóa tài khoản quản trị dùng email yopmail | P0 | Backend | 0,5 | - | Xong (02/12/2026) |

## Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO

Tổng ước lượng: 69,5 người-ngày.

| ID | Task | Ưu tiên | Team gợi ý | Ước lượng | Phụ thuộc | Trạng thái |
|---|---|---|---|---|---|---|
| [T-101](tasks/T-101-dong-bang-viec-lam-va-forum-trong-1-thang.md) | Đóng băng Việc làm và Forum trong 1 tháng | P0 | Backend + Product | 1 | - | Xong (chỉ ngừng phát triển, không sửa code) |
| [T-102](tasks/T-102-thanh-toan-cho-nguoi-mua-viet-nam.md) | Thanh toán cho người mua Việt Nam | P0 | Backend + Product | 8 | T-103 | Chờ chủ dự án chọn cổng (PayPal ưu tiên) |
| [T-103](tasks/T-103-chuan-hoa-tien-te-ve-vnd.md) | Chuẩn hóa tiền tệ về VND | P0 | Backend | 3 | - | Xong (phương án B: USD gốc, VND hiển thị) |
| [T-104](tasks/T-104-trang-phap-ly-va-tin-cay-cho-cua-hang.md) | Trang pháp lý và tin cậy cho cửa hàng | P1 | Product + Frontend | 3 | - | Chưa bắt đầu |
| [T-105](tasks/T-105-demo-va-preview-source-game-link-tai-co-chu-ky-l.md) | Demo và preview source game, link tải có chữ ký, log tải | P1 | Backend + Frontend | 6 | - | Chưa bắt đầu |
| [T-106](tasks/T-106-chon-san-pham-chu-luc-dinh-gia-va-goi-bundle.md) | Chọn sản phẩm chủ lực, định giá và gói bundle | P0 | Product + SEO | 5 | - | Chưa bắt đầu |
| [T-107](tasks/T-107-tuyen-va-onboard-seller.md) | Tuyển và onboard seller | P1 | Backend + Product | 6 | T-104 | Chưa bắt đầu |
| [T-108](tasks/T-108-sua-luong-subscription-paypal-va-dat-paywall.md) | Sửa luồng subscription PayPal và đặt paywall | P0 | Backend + Frontend | 6 | T-004, T-103 | Code xong, chờ 1 thanh toán thật |
| [T-109](tasks/T-109-tap-trung-cong-cu-ai-chu-luc-va-kiem-soat-chi-ph.md) | Tập trung công cụ AI chủ lực và kiểm soát chi phí | P1 | Backend + Product | 4 | T-004 | Chưa bắt đầu |
| [T-110](tasks/T-110-seo-landing-page-thuong-mai-schema-va-lien-ket-n.md) | SEO: landing page thương mại, schema và liên kết nội bộ | P0 | SEO + Frontend | 6 | T-106 | Chưa bắt đầu |
| [T-111](tasks/T-111-seo-ky-thuat-cac-loi-nho-va-toc-do.md) | SEO kỹ thuật: các lỗi nhỏ và tốc độ | P1 | Frontend + SEO | 2 | - | Xong (LCP layout cũ còn 2,6-4,1 s; cache HTML cần sửa phía web trước) |
| [T-112](tasks/T-112-email-vong-doi-nguoi-dung.md) | Email vòng đời người dùng | P1 | Backend | 5 | T-003 | Chưa bắt đầu |
| [T-014](tasks/T-014-tich-hop-openrouter-chon-model-theo-goi.md) | Tích hợp OpenRouter, chọn model theo gói | P0 | Backend | 2 | T-004 | Xong (03/12/2026), đã thử qua HTTP thật |
| [T-015](tasks/T-015-tang-toc-ai-chat-va-trai-nghiem-cho.md) | Tăng tốc AI Chat và trải nghiệm chờ | P0 | Backend + Frontend | 1 | T-014 | Xong (03/12/2026) |
| [T-016](tasks/T-016-hien-thi-trang-thai-ai-dang-suy-nghi.md) | Hiển thị trạng thái "AI đang suy nghĩ" trong chat | P0 | Frontend | 0,5 | T-015 | Xong |
| [T-017](tasks/T-017-menu-ai-mot-muc-va-toi-gian-man-hinh-ai.md) | Menu "AI For Game" một mục và tối giản màn hình AI (lịch sử chat, chọn engine và tài sản) | P0 | Frontend + Backend | 4 | T-016 | Xong |
| [T-018](tasks/T-018-thu-vien-prompt-goi-y-va-huong-dan-ai-for-game.md) | Thư viện prompt gợi ý và hướng dẫn dùng AI For Game | P1 | Backend + Product + Frontend | 3 | T-017 | Xong |
| [T-019](tasks/T-019-api-quan-ly-ai-for-game-cho-app-quan-ly.md) | API quản lý AI For Game (prompt, engine, tài sản, thống kê) cho app quản lý riêng | P1 | Backend | 3 | T-017, T-018 | Xong |
| [T-020](tasks/T-020-tach-han-muc-chat-ai-va-cap-nhat-dieu-khoan-ai.md) | Tách hạn mức chat AI và cập nhật điều khoản nhà cung cấp AI | P0 | Backend + Product | 1 | T-017, T-019 | Xong |

## Giai đoạn 2 (tuần 6-14): Nâng nền tảng và giảm nợ kỹ thuật

Tổng ước lượng: 66 người-ngày.

| ID | Task | Ưu tiên | Team gợi ý | Ước lượng | Phụ thuộc | Trạng thái |
|---|---|---|---|---|---|---|
| [T-201](tasks/T-201-nen-tang-test-cho-cac-duong-tien.md) | Nền tảng test cho các đường tiền | P0 | Backend + QA | 8 | T-006 | Chưa bắt đầu |
| [T-202](tasks/T-202-kiem-ke-va-go-cac-module-bagisto-khong-dung.md) | Kiểm kê và gỡ các module Bagisto không dùng | P1 | Backend | 5 | T-201 | Chưa bắt đầu |
| [T-203](tasks/T-203-spike-nang-laravel-11-len-ban-moi.md) | Spike nâng Laravel 11 lên bản mới | P1 | Backend | 3 | T-201 | Chưa bắt đầu |
| [T-204](tasks/T-204-thay-loi-ban-hang-bagisto-bang-loi-nho-viet-bang.md) | Thay lõi bán hàng Bagisto bằng lõi nhỏ viết bằng Laravel (Epic) | P1 | Backend (lead) + QA | 30 | T-201, T-202, T-203 | Chưa bắt đầu |
| [T-205](tasks/T-205-tach-cac-controller-qua-lon.md) | Tách các controller quá lớn | P2 | Backend | 8 | T-201 | Chưa bắt đầu |
| [T-206](tasks/T-206-moi-truong-staging-va-ci-cd-an-toan.md) | Môi trường staging và CI/CD an toàn | P1 | DevOps | 5 | T-006 | Chưa bắt đầu |
| [T-207](tasks/T-207-tinh-gon-ha-tang-va-ke-hoach-cong-suat.md) | Tinh gọn hạ tầng và kế hoạch công suất | P2 | DevOps | 3 | - | Chưa bắt đầu |
| [T-208](tasks/T-208-giam-sat-va-canh-bao.md) | Giám sát và cảnh báo | P1 | DevOps | 2 | - | Chưa bắt đầu |
| [T-209](tasks/T-209-cap-nhat-tai-lieu-du-an.md) | Cập nhật tài liệu dự án | P2 | Backend | 1 | - | Chưa bắt đầu |
| [T-210](tasks/T-210-ve-sinh-repository.md) | Vệ sinh repository | P2 | Backend | 1 | - | Chưa bắt đầu |

## Thứ tự làm việc gợi ý

- Bắt đầu song song ngay: T-001, T-002, T-003, T-004, T-005, T-007 (tuần 1).
- T-101 (đóng băng) làm đầu giai đoạn 1 để giải phóng tài nguyên.
- T-103 trước T-102 và T-108 (cần thống nhất tiền tệ). T-104 trước T-107.
- T-201 (test) là điều kiện cho T-202, T-203, T-204, T-205. Không bắt đầu T-204 khi T-201 chưa xong.
- T-204 là epic lớn nhất; chỉ bắt đầu sau khi xem số liệu doanh thu cuối giai đoạn 1.
