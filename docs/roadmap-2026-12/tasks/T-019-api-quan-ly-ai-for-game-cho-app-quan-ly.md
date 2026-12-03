# T-019: API quản lý AI For Game cho app quản lý riêng

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P1 |
| Team gợi ý | Backend |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | T-017, T-018 |
| Trạng thái | Đang làm (bắt đầu 03/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Chủ dự án quản lý prompt, engine và xem tài sản/hoạt động AI của user từ **app quản lý riêng** (không dùng trang admin Bagisto trên website), qua một bộ API REST có tài liệu OpenAPI.

## Bối cảnh

- Chủ dự án (03/12/2026): "hệ thống quản lý prompt và tài sản sẽ được quản lý, xây dựng bộ API quản lý này tôi sẽ tích hợp vào app quản lý (giống như admin, nhưng tôi không dùng admin trên website đang có)".
- Site đã có chuẩn API quản lý, nên dùng lại để app quản lý tích hợp một kiểu:
  - Prefix `/api/manage/...`, middleware `api.key` (`App\Http\Middleware\ApiKeyAuth`): header `X-Api-Key`, so với `admins.api_token` (sha256). Hiện có 4 admin có `api_token`.
  - Ví dụ: `routes/api-blog-manage.php`, `routes/api-ecommerce-manage.php`, đăng ký trong `bootstrap/app.php`.
  - Định dạng trả về: `{"success": true, "data": ...}`.
  - Tài liệu: `docs/openapi.yaml`, `docs/openapi.json`.

## Thiết kế API

File route mới `routes/api-ai-manage.php`, prefix `/api/manage/ai`, middleware `['api.key', 'throttle:60,1']`; các route ghi thêm `throttle:20,1`. Controller `App\Http\Controllers\Api\AiManageController` (hoặc tách nhỏ theo nhóm), validate bằng FormRequest.

### Prompt và nhóm prompt

| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/prompt-categories` | Danh sách nhóm (kèm số prompt) |
| POST | `/prompt-categories` | Tạo nhóm |
| PUT | `/prompt-categories/{id}` | Sửa nhóm |
| DELETE | `/prompt-categories/{id}` | Xóa nhóm (từ chối 409 nếu còn prompt) |
| GET | `/prompts?category_id=&engine=&is_active=&q=&sort=usage_count&page=` | Danh sách prompt, phân trang |
| GET | `/prompts/{id}` | Chi tiết, đủ vi/en/de |
| POST | `/prompts` | Tạo prompt |
| PUT | `/prompts/{id}` | Sửa prompt |
| POST | `/prompts/{id}/status` | Bật/tắt `is_active`, `is_featured` |
| POST | `/prompts/reorder` | Đổi `sort_order` hàng loạt `[{id, sort_order}]` |
| DELETE | `/prompts/{id}` | Xóa mềm |
| POST | `/prompts/{id}/restore` | Khôi phục |
| GET | `/prompts/export` | Xuất JSON toàn bộ (để sao lưu và chỉnh hàng loạt) |
| POST | `/prompts/import` | Nhập JSON, upsert theo `slug`, có `dry_run=true` để xem trước |

### Engine

| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/engines` | Danh sách |
| POST | `/engines` | Tạo |
| PUT | `/engines/{id}` | Sửa (`name`, `language`, `prompt_hint`, `sort_order`, `is_active`) |
| DELETE | `/engines/{id}` | Xóa (khuyến nghị tắt thay vì xóa) |

### Tài sản và hoạt động của user (chỉ đọc, trừ ẩn/xóa)

Tài sản ở đây là đúng phạm vi của T-017: source game user đã mua (chỉ mô tả sản phẩm) và kết quả AI của user (văn bản). API không trả file tải về, link tải hay code.

| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/customers/{id}/assets` | Tài sản user đó chọn được làm ngữ cảnh |
| GET | `/sessions?customer_id=&from=&to=&status=&page=` | Danh sách cuộc trò chuyện (tiêu đề, số tin, model, token, chi phí) |
| GET | `/sessions/{session_id}` | Nội dung cuộc trò chuyện (để hỗ trợ user, xử lý khiếu nại) |
| DELETE | `/sessions/{session_id}` | Xóa cuộc trò chuyện (khi user yêu cầu xóa dữ liệu) |
| GET | `/results?customer_id=&tool_type=&page=` | Kết quả AI (concept, GDD, asset) |
| POST | `/results/{id}/hide` | Ẩn một kết quả khỏi hộp chọn tài sản của user (nội dung vi phạm) |

### Thống kê

| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/stats?from=&to=` | Số lượt chat, số user dùng, tỷ lệ lỗi, token, chi phí USD theo ngày và theo model, top prompt theo `usage_count`, top engine |

### Quy tắc chung

- Mọi thay đổi ghi log `ai.manage` (admin id, hành động, id đối tượng, thay đổi) để truy vết; không ghi API key.
- Ghi dữ liệu xong thì xóa cache prompt và engine (T-018).
- Validate:
  - `slug` dạng `[a-z0-9-]`, duy nhất.
  - `title`/`body` bắt buộc có `vi`; `body` tối đa 2.000 ký tự mỗi ngôn ngữ.
  - `engines` chỉ nhận slug có trong `ai_engines`.
- Lỗi trả `{"success": false, "message": ..., "errors": {...}}` với mã 401/404/409/422.
- Nội dung chat là dữ liệu cá nhân: chỉ API key admin mới đọc được. Ghi rõ trong điều khoản AI (`/dieu-khoan-ai`) rằng hội thoại được lưu để hỗ trợ và xóa được theo yêu cầu.

### Bảo mật key

- Khuyến nghị tạo một admin riêng cho app quản lý (ví dụ `app-manager`), cấp `api_token` riêng, để thu hồi được mà không ảnh hưởng tích hợp khác.
- Key chỉ đi qua HTTPS (Cloudflare). Không ghi key vào log hay tài liệu.

### Tài liệu cho app quản lý

- Thêm toàn bộ endpoint vào `docs/openapi.yaml` và `docs/openapi.json` (tag `AI Manage`), có ví dụ request/response.
- Thêm `docs/ai/MANAGE-API.md`: cách lấy key, ví dụ `curl`, luồng thường dùng (tạo prompt, bật nổi bật, nhập/xuất JSON, xem thống kê).

## Việc cần làm

- [ ] `routes/api-ai-manage.php`, đăng ký trong `bootstrap/app.php` giống các file manage khác; kiểm tra `route:cache` vẫn chạy.
- [ ] Controller và FormRequest cho prompt, nhóm, engine, tài sản, sessions, results, stats.
- [ ] Cột `is_hidden` (hoặc ghi vào `metadata`) cho kết quả AI bị ẩn; hộp chọn tài sản của T-017 bỏ qua các kết quả này.
- [ ] Log `ai.manage` và xóa cache khi ghi.
- [ ] OpenAPI và `docs/ai/MANAGE-API.md`.
- [ ] Tạo admin `app-manager` và key cho app quản lý (cần chủ dự án đồng ý; key gửi riêng, không qua chat).
- [ ] Feature test:
  - Không có key hoặc key sai trả 401.
  - CRUD prompt; import `dry_run` không ghi DB.
  - Xóa nhóm còn prompt trả 409.
  - Endpoint tài sản không trả link tải hay file.
- [ ] `route:cache`, restart `lg-php`, `smoke-check.sh`, thử bằng `curl` với key thật.

## Tiêu chí nghiệm thu

- [ ] App quản lý dùng được toàn bộ CRUD prompt và engine chỉ với `X-Api-Key`, không cần vào admin website.
- [ ] Sửa prompt qua API thì màn hình AI For Game thấy thay đổi (sau khi xóa cache).
- [ ] Xem được danh sách và nội dung cuộc trò chuyện, xóa được theo yêu cầu user.
- [ ] Thống kê khớp với dữ liệu `ai_tool_histories` trong cùng khoảng ngày.
- [ ] OpenAPI hợp lệ (kiểm tra bằng validator) và có đủ endpoint mới.

## Rủi ro và lưu ý

- `api.key` hiện cho phép mọi admin có token gọi mọi API manage (không phân quyền theo nhóm). Nếu app quản lý cần phân quyền, làm task riêng.
- Không mở các endpoint này ra ngoài prefix `/api/manage`; giữ throttle.
- Deploy thủ công theo `runbooks/MANUAL-BUILD.md`, commit `[skip ci]`.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
