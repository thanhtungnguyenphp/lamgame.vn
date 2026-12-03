# Kế hoạch phát triển lamgame.vn (12/2026 - 03/2027)

Bộ tài liệu này gom đánh giá hiện trạng, kế hoạch và danh sách task để giao cho các team. Ngày lập: 02/12/2026.

## Mục tiêu

Chủ dự án chọn hướng: **tăng doanh thu và SEO**, tập trung vào **marketplace source game** và **subscription AI**. Hai mảng **Việc làm (ứng tuyển)** và **Forum** tạm đóng băng 1 tháng. Dự án muốn **nâng cấp Laravel và bỏ dần fork Bagisto**, nhưng sau khi có số liệu doanh thu.

## Tình hình hiện tại trong 6 dòng

- Người dùng đăng ký tăng, nhưng **phần lớn từ 16/11/2026 là bot** (khoảng 85% chưa xác minh email). Người dùng thật: vài người mỗi tuần.
- **Doanh thu thực tế gần như bằng 0**: 1 đơn PayPal 1,50 USD, chưa có subscription trả phí.
- **AI Tools hỏng từ 06/2026** (4 lượt dùng, cả 4 lỗi) và không ai dùng từ đó.
- Có **một lỗ hổng bảo mật rõ ràng** (xóa banner không cần đăng nhập) và 91 advisory trong các gói PHP.
- Test gần như không có, backup chỉ nằm trên cùng máy chủ.
- Hạ tầng đã được dọn và tối ưu ngày 02/12/2026 (xem [01-OPERATIONS-CHANGELOG.md](01-OPERATIONS-CHANGELOG.md)).

Chi tiết và cách tái tạo số liệu: [00-ASSESSMENT.md](00-ASSESSMENT.md).

## Cấu trúc thư mục

| File | Nội dung |
|---|---|
| [00-ASSESSMENT.md](00-ASSESSMENT.md) | Đánh giá hiện trạng: kiến trúc, số liệu kinh doanh, bảo mật, chất lượng code |
| [01-OPERATIONS-CHANGELOG.md](01-OPERATIONS-CHANGELOG.md) | Những thay đổi hạ tầng đã làm, runbook vận hành, sự cố đã biết |
| [TASKS.md](TASKS.md) | Danh sách 38 task theo giai đoạn, ước lượng và phụ thuộc |
| [tasks.csv](tasks.csv) | Cùng danh sách ở dạng CSV để nhập vào Jira, Trello, Linear |
| [runbooks/MANUAL-BUILD.md](runbooks/MANUAL-BUILD.md) | Quy trình build và deploy thủ công (dùng khi CI/CD lỗi), kèm `scripts/smoke-check.sh` |
| [../ai/README.md](../ai/README.md) | Chức năng AI: luồng vận hành, chọn model theo gói (OpenRouter), mã nguồn, xử lý sự cố |
| [tasks/](tasks/) | Mỗi task một file: mục tiêu, bối cảnh, việc cần làm, tiêu chí nghiệm thu, rủi ro |

## Ba giai đoạn

| Giai đoạn | Thời gian | Mục tiêu |
|---|---|---|
| 0 | Tuần 1 | Dừng rủi ro (bảo mật, bot, backup) và có số đo (analytics, báo cáo tuần). Không làm tính năng mới. |
| 1 | Tuần 2-5 | Doanh thu: thanh toán cho người Việt, tiền tệ VND, tin cậy, sản phẩm chủ lực, seller, subscription AI, SEO thương mại, email. Đóng băng Việc làm và Forum. |
| 2 | Tuần 6-14 | Nền tảng: test, gỡ module Bagisto, nâng Laravel, lõi bán hàng mới, staging, giám sát, dọn nợ kỹ thuật. |

Tổng ước lượng theo giai đoạn nằm ở [TASKS.md](TASKS.md).

## Cách giao việc

1. Mở [TASKS.md](TASKS.md), chọn task. Mỗi task đủ thông tin để một team làm mà không cần hỏi lại. Nếu có điểm chưa rõ, ghi câu hỏi vào cuối file task và mở pull request.
2. Điền tên người nhận vào dòng "Người nhận" trong file task, và cập nhật "Trạng thái": Chưa bắt đầu, Đang làm, Chờ review, Xong.
3. Nhập `tasks.csv` vào công cụ quản lý công việc nếu cần (cột `depends_on` ngăn cách bằng dấu chấm phẩy).
4. Mỗi pull request ghi ID task (ví dụ `T-001`) trong tiêu đề.

## Quy tắc làm việc

- **Mọi push vào `main` tự chạy CI và nếu CI xanh thì tự deploy lên production** (workflow `deploy.yml`: `git pull`, `composer install`, `migrate --force`, xóa và nạp cache, restart `lg-php`). Làm việc trên nhánh riêng, mở pull request, chỉ merge khi đã review.
- Không thay đổi trực tiếp trên máy chủ production ngoài các runbook trong tài liệu này.
- Không đưa secret (mật khẩu, API key, file credentials) vào repo, chat hay tài liệu. Dùng `.env` hoặc secret store.
- Mỗi thay đổi hành vi liên quan đến tiền hoặc xác thực cần có test (xem T-201).
- Chạy lệnh artisan bên trong container: `docker exec lg-php php artisan ...` (host dùng PHP 8.2, container dùng 8.3).
- Xem [01-OPERATIONS-CHANGELOG.md](01-OPERATIONS-CHANGELOG.md) trước khi sửa nginx, Docker hoặc OPcache.

## Quyết định cần chủ dự án chốt

| # | Câu hỏi | Task bị ảnh hưởng |
|---|---|---|
| 1 | Cổng thanh toán Việt Nam nào: VietQR đối soát tự động (SePay, Casso) hay VNPay, MoMo? | T-102 |
| 2 | Sau 1 tháng đóng băng: giữ, gộp hay dừng hẳn Việc làm và Forum? Ngày xem lại đề xuất: 02/01/2027. | T-101 |
| 3 | Mức rủi ro chấp nhận khi bỏ Bagisto (T-204)? Đề xuất: làm sau giai đoạn 1. | T-202, T-203, T-204 |
| 4 | Ngân sách và nơi lưu backup ngoài máy (B2, S3, Drive)? | T-007 |
| 5 | Ai duyệt nội dung pháp lý và thủ tục Bộ Công Thương? | T-104 |
| 6 | Có client mobile nào kết nối WebSocket (cổng 6001, Soketi) không? | T-207 |

## Chỉ số theo dõi sau giai đoạn 1

Số đăng ký đã xác minh, tỉ lệ xem sản phẩm sang mua, số đơn trả tiền, số người chạy AI thành công, số subscription trả phí, lượt hiển thị và click từ Search Console. Cách đo: T-005.

## Giả định và giới hạn

- Số liệu lấy từ DB production ngày 02/12/2026, chỉ đọc. Lưu lượng truy cập thực không có trong DB nên chưa biết.
- Ước lượng người-ngày là thô. Team nhận việc nên xác nhận lại trước khi cam kết.
- Chưa chạy bộ test hiện có vì `phpunit.xml` chưa cấu hình DB riêng (xem T-201).
- Kết quả CI/CD trên GitHub sau lần push gần nhất chưa được kiểm tra.
