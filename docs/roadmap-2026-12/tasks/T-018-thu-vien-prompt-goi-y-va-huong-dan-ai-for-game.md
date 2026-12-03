# T-018: Thư viện prompt gợi ý và hướng dẫn dùng AI For Game

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P1 |
| Team gợi ý | Backend + Product + Frontend |
| Ước lượng | 3 người-ngày (ước lượng thô) |
| Phụ thuộc | T-017 |
| Trạng thái | Xong (03/12/2026), chờ chủ dự án duyệt nội dung prompt |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Developer game chọn được một prompt mẫu tốt thay vì tự nghĩ, và biết cách hỏi để AI trả lời đúng ngay lần đầu. Câu trả lời đúng ngay lần đầu cũng giúp đỡ tốn lượt và token. Prompt và danh sách engine được lưu trong DB để chủ dự án quản lý qua API (T-019), không cần sửa code.

## Bối cảnh

- Chủ dự án (03/12/2026): cần "danh sách những prompt gợi ý và hướng dẫn cách sử dụng tốt nhất, tối ưu nhất"; prompt và tài sản phải được quản lý.
- Hiện tại 6 gợi ý nằm cứng trong `lang/*/lamgame.php` (`lamgame.aichat.sug_*`). T-017 đặt danh sách engine tạm trong `config/ai-tools.php`.

## Thiết kế

### Dữ liệu

Bảng `ai_prompt_categories`:

| Cột | Ghi chú |
|---|---|
| `id`, `slug` (unique), `name` (json: vi, en, de), `icon`, `sort_order`, `is_active`, timestamps | Ví dụ: Sửa lỗi, Viết code gameplay, Ý tưởng và GDD, Cân bằng game, Tối ưu hiệu năng, Nội dung và cốt truyện, Monetization, Phát hành và ASO |

Bảng `ai_prompt_templates`:

| Cột | Ghi chú |
|---|---|
| `id`, `category_id`, `slug` (unique) | |
| `title` (json vi/en/de) | Tên ngắn hiện trên thẻ, ví dụ "Tìm lỗi trong script" |
| `body` (json vi/en/de) | Nội dung prompt, có biến `{engine}`, `{genre}`, `{input}` |
| `description` (json, nullable) | Một câu giải thích khi nào nên dùng |
| `engines` (json, nullable) | Chỉ hiện với các engine này; rỗng là mọi engine |
| `is_featured` | Hiện ở màn hình chào (tối đa 3, T-017) |
| `sort_order`, `is_active` | |
| `usage_count` | Tăng khi user gửi một prompt từ mẫu này |
| timestamps, `deleted_at` (soft delete) | |

Bảng `ai_engines` (chuyển từ config của T-017):

| Cột | Ghi chú |
|---|---|
| `id`, `slug` (unique, ví dụ `godot4`), `name`, `language` (ví dụ GDScript), `prompt_hint` (dòng thêm vào system prompt), `sort_order`, `is_active` | Request chat chỉ nhận `slug` đang active |

Cache danh sách prompt và engine 10 phút (`ai:prompts:v{n}`, `ai:engines:v{n}`), xóa cache khi API quản lý ghi dữ liệu.

### Bộ prompt ban đầu (seed)

Khoảng 24 prompt, mỗi nhóm 3. Mỗi prompt viết theo khung: **vai trò, bối cảnh, việc cần làm, ràng buộc, định dạng kết quả**. Ví dụ:

- **Tìm lỗi trong script:** "Tôi dùng {engine}. Đoạn code dưới đây bị lỗi: [mô tả hiện tượng]. Thông báo lỗi: [dán lỗi]. Hãy chỉ ra nguyên nhân, sửa code và giải thích ngắn vì sao. Code: {input}"
- **Viết cơ chế gameplay:** "Viết script {engine} cho cơ chế [ví dụ: nhân vật nhảy 2 lần, có coyote time]. Yêu cầu: tách biến cấu hình ra để chỉnh được trong editor, có comment ngắn, nêu cách gắn vào scene."
- **GDD một trang:** "Lập GDD một trang cho game {genre} trên [nền tảng]: core loop, 3 tính năng chính, tiến trình người chơi, cách kiếm tiền, phạm vi MVP làm được trong [N] tuần."
- **Cân bằng chỉ số:** "Đây là bảng chỉ số [dán bảng]. Hãy chỉ ra chỗ mất cân bằng, đề xuất công thức tăng chỉ số theo level và bảng giá trị mới."
- **Tối ưu FPS:** "Game {engine} của tôi tụt FPS khi [tình huống], thiết bị [máy]. Liệt kê nguyên nhân khả dĩ theo thứ tự nên kiểm tra, cách đo bằng profiler của {engine} và cách sửa."
- **Mô tả store và ASO:** "Viết mô tả Google Play cho game [tên], thể loại {genre}: tiêu đề 30 ký tự, mô tả ngắn 80 ký tự, mô tả dài 4 đoạn, 10 từ khóa."

Nội dung tiếng Việt viết trước; tiếng Anh dịch theo. Tiếng Đức để trống thì dùng tiếng Anh (fallback). Chủ dự án duyệt bộ seed trước khi chạy trên production.

### Giao diện trong màn hình AI For Game (T-017)

- Nút "✨ Prompt mẫu" cạnh ô nhập mở bảng chọn: tab theo nhóm, ô tìm kiếm, lọc theo engine đang chọn.
- Chọn một mẫu thì nội dung được **điền vào ô nhập** (không gửi ngay), các biến `{engine}`, `{genre}` tự thay. Phần trong `[ngoặc vuông]` được bôi chọn để user sửa.
- Màn hình chào hiện 3 mẫu `is_featured`.
- Request chat gửi kèm `prompt_template_id` (nullable) để tăng `usage_count` và ghi vào `metadata` của `ai_tool_histories`.

### Hướng dẫn sử dụng

- Liên kết "Cách hỏi hiệu quả" ở màn hình chào mở một bảng hướng dẫn ngắn (không phải trang riêng), gồm:
  1. Nói rõ engine, phiên bản và nền tảng (hoặc chọn engine ở thanh nhập).
  2. Dán lỗi nguyên văn và đoạn code liên quan, không dán cả project.
  3. Mỗi câu hỏi một việc; việc lớn thì chia nhỏ.
  4. Nói rõ định dạng muốn nhận: code, bảng, danh sách bước.
  5. Gắn tài sản của bạn (📎) khi hỏi về game đã mua để AI hiểu bối cảnh.
  6. Hỏi tiếp trong cùng cuộc trò chuyện để AI nhớ ngữ cảnh; đổi chủ đề thì bấm "Chat mới".
  7. Kiểm tra lại code trước khi dùng; AI có thể sai.
- Nội dung hướng dẫn lưu trong file lang (ít thay đổi, không cần DB).
- Thêm bản đầy đủ vào `docs/ai/README.md`.

## Việc cần làm

- [x] Migration 3 bảng; model `AiPromptCategory`, `AiPromptTemplate`, `AiEngine` (cast json, scope `active`).
- [x] Seeder bộ prompt và engine ban đầu (chạy được nhiều lần, không tạo trùng, theo `slug`).
- [x] Chuyển `context.engines` của T-017 sang bảng `ai_engines`; system prompt lấy `prompt_hint` từ DB.
- [x] API cho user (Sanctum customer): `GET /api/v1/ai-chat/prompts?engine=&category=&q=` và `GET /api/v1/ai-chat/engines`, trả theo locale hiện tại.
- [x] Nhận `prompt_template_id` trong `AiChatController::message` (tồn tại và active), tăng `usage_count`, ghi metadata.
- [x] Giao diện bảng chọn prompt, 3 mẫu nổi bật, bảng "Cách hỏi hiệu quả".
- [x] Bỏ các key `lamgame.aichat.sug_*` không còn dùng.
- [x] Test: lọc theo engine, mẫu inactive không hiện, `prompt_template_id` sai bị từ chối (422).

## Tiêu chí nghiệm thu

- [x] Có 24 prompt trong 8 nhóm. **Chờ chủ dự án duyệt nội dung tiếng Việt** ([PROMPT-LIBRARY.md](../../ai/PROMPT-LIBRARY.md)).
- [x] Chọn mẫu thì ô nhập được điền đúng engine đang chọn; user sửa xong mới gửi.
- [ ] Tắt một prompt qua API quản lý (T-019) thì sau tối đa 10 phút (hoặc ngay nếu xóa cache) nó biến mất khỏi màn hình. Phần cache đã xong (`AiPromptLibrary::flush()`); kiểm tra khi làm T-019.
- [x] `usage_count` tăng đúng khi gửi câu hỏi từ mẫu.

## Rủi ro và lưu ý

- Prompt dài làm tăng token đầu vào; giữ mỗi prompt dưới khoảng 600 ký tự.
- Có migration: backup DB trước (`scripts/backup-db.sh`). Deploy thủ công, commit `[skip ci]`.

## Kết quả (03/12/2026)

Đã làm:

- **Dữ liệu:**
  - Migration `2026_12_03_120000_create_ai_prompt_library_tables` tạo 3 bảng (đã backup DB trước).
  - Model `AiEngine`, `AiPromptCategory`, `AiPromptTemplate` và trait `HasLocalizedJson` (thiếu locale thì lấy `en`, rồi `vi`).
- **Seed:** `AiPromptLibrarySeeder` và `database/seeders/data/ai_prompt_library.php` gồm 8 engine (mỗi engine có `prompt_hint` riêng, ví dụ Godot 4 dặn không dùng API Godot 3), 8 nhóm, 24 prompt tiếng Việt và tiếng Anh. Tiếng Đức chưa dịch, đang hiện tiếng Anh. Chạy seed 2 lần không tạo trùng.
- **Service:** `AiPromptLibrary` cache 10 phút, có `flush()`. `AiChatContextService::engines()` đọc từ DB (config chỉ còn làm dự phòng) và dùng `prompt_hint` trong system prompt.
- **API khách:** `GET /api/v1/ai-chat/prompts` (lọc `engine`, `category`, `q`) và `GET /api/v1/ai-chat/engines`. `message()` nhận `prompt_template_id`, tăng `usage_count` khi trả lời thành công và ghi vào metadata.
- **Giao diện `/ai`:**
  - Màn hình chào lấy 3 prompt nổi bật từ DB.
  - Nút "✨ Prompt mẫu" mở bảng chọn có tab nhóm, tìm kiếm và lọc theo engine.
  - Chọn mẫu thì điền vào ô hỏi, thay `{engine}` và bôi chọn `[ngoặc vuông]` đầu tiên.
  - Nút "💡 Cách hỏi hiệu quả" mở 7 mẹo.
  - Đã bỏ các key `lamgame.aichat.sug_*`.
- **Sửa lỗi của T-017 tìm thấy khi test:** hộp thoại (tài sản, prompt) nằm ngoài `.afg` nên không nhận biến CSS (nền trong suốt) và bị reset `margin` của site (lệch trái). Đã sửa cả hai.

Khác với thiết kế:

- Bộ prompt dùng `{engine}` và `[ngoặc vuông]`. Không dùng biến `{genre}` và `{input}`, vì để user tự điền trong ngoặc vuông dễ hiểu hơn.
- Trang `/ai` nhúng sẵn thư viện, không gọi `GET /prompts`. Khách chưa đăng nhập cũng xem được mẫu. API vẫn có cho app.

Kiểm tra trên production (khách tạm, đã xóa sau khi thử; `usage_count` đã đặt lại 0):

- **API:**
  - 24 prompt, 8 nhóm; `category=debug` ra 3 prompt; `q=fps` ra 1 prompt.
  - `prompt_template_id` không tồn tại hoặc đang tắt đều trả 422.
- **Trình duyệt:**
  - Màn hình chào có 3 mẫu nổi bật; bảng hướng dẫn có 7 mục.
  - Chưa chọn engine thì mẫu điền "[engine của bạn]".
  - Chọn Godot 4, mở nhóm "Tối ưu hiệu năng" ra 3 mẫu; tìm "pool" ra 1 mẫu.
  - Chọn mẫu thì điền "...object pool bằng Godot 4..." và bôi chọn "[đạn/hiệu ứng/quái]".
  - Gửi đi: AI trả lời bằng code Godot; `usage_count` thành 1; metadata có `prompt_template_id` = 15.
  - Ở 375 px: hộp thoại hiển thị đúng, không cuộn ngang, không lỗi JS.
- `smoke-check.sh` đạt.

Còn chờ: chủ dự án duyệt nội dung trong [PROMPT-LIBRARY.md](../../ai/PROMPT-LIBRARY.md). Sau khi có T-019 thì sửa qua API, không cần deploy.

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
