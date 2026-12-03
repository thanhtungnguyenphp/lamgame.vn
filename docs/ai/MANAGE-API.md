# API quản lý AI For Game (T-019)

API cho app quản lý riêng của chủ dự án. App dùng API này để quản lý prompt, engine, tài sản, lịch sử chat và thống kê của AI For Game mà không cần vào trang admin của website.

- Base URL: `https://lamgame.vn/api/manage/ai`
- Xác thực: header `X-Api-Key: <key>` (middleware `api.key`, giống các API `/api/manage/*` khác)
- Giới hạn: 60 yêu cầu/phút cho mỗi IP; các yêu cầu ghi (POST, PUT, DELETE) 20/phút
- Đặc tả: [`docs/openapi.yaml`](../openapi.yaml) và [`docs/openapi.json`](../openapi.json), tag **AI Manage**
- Mã nguồn: `routes/api-ai-manage.php`, `app/Http/Controllers/Api/AiManage/`

## 1. Lấy API key

Key là `api_token` của một tài khoản admin. Database chỉ lưu `sha256(key)`, nên key gốc phải được lưu ở app quản lý.

Khuyến nghị: tạo một admin riêng cho app quản lý. Khi cần thu hồi key, chỉ phải khóa admin này, các tích hợp khác không bị ảnh hưởng. Chạy trên server (không dán key vào chat hay tài liệu):

```bash
docker exec -it lg-php php artisan tinker
>>> $key = bin2hex(random_bytes(32));
>>> $admin = \Webkul\User\Models\Admin::firstOrNew(['email' => 'app-manager@lamgame.vn']);
>>> $admin->fill(['name' => 'App Manager', 'password' => bcrypt(bin2hex(random_bytes(16))), 'status' => 1, 'role_id' => 1]);
>>> $admin->api_token = hash('sha256', $key); $admin->save();
>>> echo $key;   // chép vào app quản lý, rồi đóng tinker
```

Thu hồi key: đặt `api_token = NULL` cho admin đó. Đổi key: chạy lại các lệnh trên.

Lưu ý: `api.key` chưa phân quyền theo nhóm API. Mọi admin có key đều gọi được mọi `/api/manage/*`.

## 2. Định dạng trả về

```json
{"success": true, "data": {...}}
{"success": true, "data": [...], "meta": {"current_page": 1, "last_page": 2, "per_page": 20, "total": 24}}
{"success": false, "message": "Dữ liệu không hợp lệ.", "errors": {"title.vi": ["..."]}}
```

| Mã | Ý nghĩa |
|---|---|
| 200, 201 | thành công, đã tạo |
| 401 | thiếu hoặc sai `X-Api-Key` |
| 404 | không tìm thấy |
| 409 | xung đột (xóa nhóm còn prompt, xóa engine đang được prompt dùng) |
| 422 | dữ liệu không hợp lệ (`errors` theo từng trường) |
| 429 | quá giới hạn yêu cầu |

Các trường văn bản (`name` của nhóm; `title`, `body`, `description` của prompt) là object theo ngôn ngữ: `{"vi": "...", "en": "...", "de": "..."}`. Bắt buộc có `vi`. Thiếu ngôn ngữ nào thì website hiện bản `en`, rồi đến `vi`.

Trong `body` của prompt:

- `{engine}` được thay bằng engine user đang chọn.
- `[ngoặc vuông]` là phần user tự điền. Phần đầu tiên được bôi chọn sẵn khi user chọn mẫu.

## 3. Endpoint

| Method | Đường dẫn | Việc |
|---|---|---|
| GET | `/prompt-categories` | danh sách nhóm, kèm `prompt_count` |
| POST | `/prompt-categories` | tạo nhóm |
| PUT | `/prompt-categories/{id}` | sửa nhóm (gửi trường cần đổi) |
| DELETE | `/prompt-categories/{id}` | xóa nhóm; còn prompt thì 409 (nên tắt bằng `is_active=false`) |
| GET | `/prompts` | lọc `category_id`, `engine`, `is_active`, `is_featured`, `q`, `trashed=with\|only`; sắp xếp `sort` (`sort_order`, `usage_count`, ...), `dir`; `per_page` ≤ 100 |
| GET | `/prompts/{id}` | chi tiết (kể cả prompt đã xóa mềm) |
| POST | `/prompts` | tạo prompt |
| PUT | `/prompts/{id}` | sửa prompt (gửi trường cần đổi) |
| POST | `/prompts/{id}/status` | `{"is_active": bool, "is_featured": bool}` |
| POST | `/prompts/reorder` | `{"items": [{"id": 1, "sort_order": 10}]}` |
| DELETE | `/prompts/{id}` | xóa mềm |
| POST | `/prompts/{id}/restore` | khôi phục |
| GET | `/prompts/export` | xuất engine, nhóm, prompt (JSON) |
| POST | `/prompts/import` | nhập theo `slug`, có `dry_run` |
| GET, POST | `/engines` | danh sách, tạo engine |
| PUT, DELETE | `/engines/{id}` | sửa, xóa engine (đang được prompt dùng thì 409) |
| GET | `/customers/{id}/assets` | tài sản khách gắn được làm ngữ cảnh (chỉ mô tả) |
| GET | `/sessions` | lọc `customer_id`, `from`, `to`, `status=ok\|has_failed` |
| GET | `/sessions/{session_id}` | nội dung cuộc trò chuyện: model, token, chi phí, lỗi |
| DELETE | `/sessions/{session_id}` | xóa cuộc trò chuyện |
| GET | `/results` | kết quả AI khác chat; lọc `customer_id`, `tool_type`, `status`, `is_hidden` |
| POST | `/results/{id}/hide` | `{"hidden": true}` ẩn khỏi hộp chọn tài sản của khách; `false` để hiện lại |
| GET | `/stats?from=&to=` | tổng hợp, theo ngày, theo tool, theo model, top prompt, top engine |

Website cache thư viện prompt 10 phút. Mọi lệnh ghi qua API xóa cache ngay, nên thay đổi hiện trên `/ai` ở lần tải trang tiếp theo.

## 4. Ví dụ

```bash
export LG_KEY='...'            # key của app quản lý
API=https://lamgame.vn/api/manage/ai
H=(-H "X-Api-Key: $LG_KEY" -H "Accept: application/json" -H "Content-Type: application/json")

# Prompt dùng nhiều nhất
curl -s "${H[@]}" "$API/prompts?sort=usage_count&per_page=10"

# Tạo prompt mới trong nhóm "debug" (category_id lấy từ /prompt-categories)
curl -s "${H[@]}" -X POST "$API/prompts" -d '{
  "category_id": 1,
  "slug": "debug-null-reference",
  "title": {"vi": "Sửa lỗi NullReference", "en": "Fix a NullReference error"},
  "body":  {"vi": "Tôi dùng {engine}. Code bị NullReferenceException ở dòng [số dòng]:\n[dán code]",
            "en": "I use {engine}. My code throws NullReferenceException at line [line]:\n[paste code]"},
  "engines": ["unity"]
}'

# Đưa lên màn hình chào (tối đa 3 prompt nổi bật được hiện)
curl -s "${H[@]}" -X POST "$API/prompts/25/status" -d '{"is_featured": true}'

# Sửa hàng loạt: xuất, sửa file, kiểm tra thử, rồi nhập thật
curl -s "${H[@]}" "$API/prompts/export" | jq '{prompts: .data.prompts}' > prompts.json
# ... sửa prompts.json ...
jq '. + {dry_run: true}' prompts.json | curl -s "${H[@]}" -X POST "$API/prompts/import" -d @-
curl -s "${H[@]}" -X POST "$API/prompts/import" -d @prompts.json

# Hỗ trợ khách 21: xem cuộc trò chuyện có lỗi, rồi xóa khi khách yêu cầu
curl -s "${H[@]}" "$API/sessions?customer_id=21&status=has_failed"
curl -s "${H[@]}" "$API/sessions/<session_id>"
curl -s "${H[@]}" -X DELETE "$API/sessions/<session_id>"

# Thống kê tháng 12
curl -s "${H[@]}" "$API/stats?from=2026-12-01&to=2026-12-31"
```

## 4b. Số liệu kinh doanh hằng tuần (T-005)

`GET https://lamgame.vn/api/manage/metrics/weekly?week=YYYY-MM-DD&weeks=1..12` (cùng `X-Api-Key`, 30 yêu cầu/phút).

- `week`: một ngày bất kỳ trong tuần cần xem (tuần ISO, thứ Hai đến Chủ nhật, giờ Việt Nam). Mặc định là tuần trước.
- `weeks` > 1: thêm `trend` gồm các tuần trước đó (đăng ký, xem sản phẩm, đơn trả tiền, doanh thu, lượt AI, gói trả phí mới, MRR).
- `data.current` và `data.previous` có cùng cấu trúc: `signups`, `marketplace` (phễu xem, giỏ, thanh toán, đơn, doanh thu theo tiền tệ, top source game), `ai` (lượt, lỗi, user, chi phí, chạm hạn mức), `subscription` (xem bảng giá, bấm đăng ký, gói mới, gói hủy, gói đang chạy, MRR, tỉ lệ chuyển đổi).

```bash
curl -s "${H[@]}" "https://lamgame.vn/api/manage/metrics/weekly?weeks=8"
```

## 5. Nhật ký thay đổi

Mỗi lệnh ghi được ghi vào `storage/logs/ai-manage-YYYY-MM-DD.log` và giữ 90 ngày. Mỗi dòng có `admin_id`, hành động, đối tượng, thay đổi và IP; không ghi API key. Kênh log `ai_manage` (trong `config/logging.php`) ghi mức `info`, nên không bị ảnh hưởng bởi `LOG_LEVEL=error` của production.

```bash
tail -f storage/logs/ai-manage-$(date +%F).log
```

## 6. Dữ liệu cá nhân

Nội dung chat là dữ liệu cá nhân của khách. Chỉ đọc khi cần hỗ trợ, xử lý khiếu nại hoặc vi phạm. Điều khoản AI (`/dieu-khoan-ai`, mục 4.2) đã ghi rõ việc này: quản trị viên có thể xem lịch sử chat khi cần hỗ trợ; khách tự xóa được cuộc trò chuyện hoặc yêu cầu xóa qua trang Liên hệ.
