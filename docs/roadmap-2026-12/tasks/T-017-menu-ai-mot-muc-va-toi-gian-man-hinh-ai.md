# T-017: Menu "AI For Game" một mục và tối giản màn hình AI cho developer game

| Mục | Giá trị |
|---|---|
| Giai đoạn | Giai đoạn 1 (tuần 2-5): Doanh thu, marketplace, AI subscription, SEO |
| Ưu tiên | P0 |
| Team gợi ý | Frontend + Backend |
| Ước lượng | 4 người-ngày (ước lượng thô) |
| Phụ thuộc | T-016 (T-018, T-019 làm tiếp sau) |
| Trạng thái | Đang làm (bắt đầu 03/12/2026) |
| Người nhận | Kiro (làm cùng chủ dự án) |

## Mục tiêu

Developer game bấm một mục **"AI For Game"** trên menu là vào thẳng màn hình hỏi AI. Màn hình chỉ có những thứ cần để làm việc: ô hỏi, lịch sử chat, chọn engine/thư viện và tài sản có sẵn làm ngữ cảnh. Bỏ kiểu menu cổ điển chia nhiều mục.

Quyết định của chủ dự án (03/12/2026):

- Tên mục menu và tên màn hình: **"AI For Game"** (giữ nguyên tiếng Anh ở cả vi, en, de).
- Không làm streaming.
- Tài sản làm ngữ cảnh: **chỉ tài sản của chính user đó, chỉ dùng mô tả** (tên, mô tả sản phẩm, thuộc tính). Không đọc code, không đọc file, không dùng tài sản của hệ thống hay của user khác.
- Prompt gợi ý được quản lý ở T-018; API quản lý prompt và tài sản cho app quản lý riêng ở T-019. T-017 dùng danh sách gợi ý tạm trong config, T-018 chuyển sang DB.

## Bối cảnh và bằng chứng

Yêu cầu của chủ dự án (03/12/2026): "menu chỉ nên 1 item, click vào là đến màn hình sử dụng hỏi liền, tránh chia nhiều item menu như kiểu cổ điển"; có thể chọn thư viện và tài sản có sẵn; có lịch sử chat với AI.

Hiện trạng đã kiểm tra trong code:

- **Menu AI bị chia nhỏ và có link hỏng.** Có 2 header đang dùng:
  - `resources/views/partials/nav-redesign.blade.php` (layout `layouts.master`): dropdown "AI Tools ▾" có 4 mục trỏ tới `/ai-tools#gdd`, `#asset`, `#name`, `#story`; menu mobile có thêm "🤖 AI Tools".
  - `resources/views/components/v2/header.blade.php` (layout `layouts.master-v2`): dropdown giống trên (dòng 41-60), thêm một mục AI Tools trong dropdown "Giải trí" (dòng 80) và mục mobile (dòng 147).
  - Trang `ai-tools-landing.blade.php` không có phần tử nào mang id `gdd`, `asset`, `name`, `story`, nên cả 4 mục dropdown đều chỉ mở trang landing ở đầu trang.
- **Đường vào màn hình hỏi bị vòng.** Menu dẫn tới `/ai-tools` (landing bán gói). Màn hình hỏi thật là `/ai-tools/dashboard` (route `lamgame.ai-tools-dashboard`, cần đăng nhập). Route `/ai` (`lamgame.ai-chat`) hiện chỉ redirect về `/ai-tools` (T-004).
- **Màn hình hỏi** `resources/views/lamgame/pages/ai-tools-dashboard.blade.php`: một khung chat, 6 gợi ý, không có lịch sử, không chọn được engine hay tài sản.
- **Lịch sử chat chưa dùng được:**
  - Ngữ cảnh hội thoại chỉ nằm trong cache `ai_chat:{customer}:{session}`, sống 120 phút (`AiToolsProxyService::chat()`).
  - Bảng `ai_tool_histories` lưu từng lượt chat (`tool_type = chat`) nhưng **không lưu `session_id`**, nên không ghép lại được cuộc trò chuyện.
  - `GET /api/v1/ai-chat/sessions` (`AiChatController::sessions`) đang `groupBy('customer_id')`, tức là trả về 1 dòng gộp mọi tin nhắn, không phải danh sách cuộc trò chuyện.
  - Trang không lưu `sessionId`; tải lại trang là mất cuộc trò chuyện đang dở.
- **Tài sản có sẵn:** bảng `downloadable_link_purchased` (8 dòng) chứa source game khách đã mua; `ai_tool_histories` chứa kết quả AI trước đó (asset, concept). Marketplace có 75 sản phẩm.
- Các API công cụ riêng (`/api/v1/ai-tools/concept`, `codegen`, `debug`, `test`, `review`, `generate-asset`, `gdd`) vẫn giữ nguyên; task này không xóa API, chỉ bỏ chúng khỏi menu.

## Thiết kế đề xuất

### 1. Menu: một mục "AI For Game"

- Thay dropdown "AI Tools ▾" bằng một link "AI For Game" trỏ `route('lamgame.ai-chat')` (`/ai`), ở cả 2 header, desktop và mobile.
- Xóa mục AI trùng trong dropdown "Giải trí" của header v2.
- Mục "AI Game Dev" (blog) không phải công cụ AI. Giữ nó ở dropdown blog/học tập, không đặt cạnh mục AI.
- Đánh dấu active khi `request()->routeIs('lamgame.ai-chat', 'lamgame.ai-tools*')`.

### 2. `/ai` là màn hình hỏi

- `/ai` hiển thị màn hình làm việc (thay cho redirect hiện tại).
  - Đã đăng nhập: vào thẳng ô hỏi, con trỏ đặt sẵn trong ô.
  - Chưa đăng nhập: vẫn thấy màn hình và gõ được. Khi bấm gửi, câu hỏi được lưu vào `sessionStorage`, rồi chuyển tới đăng nhập/đăng ký với `intended = /ai`. Quay lại trang thì câu hỏi tự điền lại (không tự gửi).
- `/ai-tools/dashboard` redirect 301 về `/ai` (giữ link cũ và bookmark).
- `/ai-tools` giữ làm landing giới thiệu và bảng giá cho SEO. Landing có nút "Dùng thử ngay" dẫn tới `/ai`; footer vẫn link tới landing.
- `/ai` gắn `noindex` (trang ứng dụng, không phải nội dung SEO) và không đưa vào sitemap.

### 3. Bố cục tối giản

```
┌───────────────┬─────────────────────────────────────────┐
│ + Chat mới    │                                         │
│               │   (tin nhắn)                            │
│ Hôm nay       │                                         │
│  • Lỗi va…    │                                         │
│  • Shader…    │   AI đang suy nghĩ... 6 giây (T-016)    │
│ 7 ngày trước  │                                         │
│  • GDD game…  ├─────────────────────────────────────────┤
│               │ [Godot 4 ▾] [📎 Tài sản]   còn 18 lượt  │
│               │ ┌─────────────────────────────────┐ ➤  │
│               │ │ Hỏi về game của bạn...          │    │
└───────────────┴─────────────────────────────────────────┘
```

- **Cột trái: lịch sử.** Nút "Chat mới" và danh sách cuộc trò chuyện nhóm theo "Hôm nay / 7 ngày trước / Cũ hơn". Trên mobile, cột này là ngăn kéo mở bằng nút ☰.
- **Giữa:** khung chat. Khi chưa có tin nhắn, chỉ hiện một câu chào ngắn và 3 gợi ý (hiện có 6) đúng nghề developer game: sửa lỗi code, viết script gameplay, lên ý tưởng/GDD.
- **Thanh nhập:** ô hỏi, nút gửi, chip chọn engine/thư viện, chip "📎 Tài sản", số lượt còn lại hiển thị nhỏ. Bỏ tiêu đề lớn "🎮 AI Game Assistant" và khung quota riêng ở đầu trang.
- Phím tắt: Enter gửi, Shift+Enter xuống dòng, `Ctrl+K` mở chat mới. Giữ nút Copy trên khối code.

### 4. Chọn engine/thư viện

- Danh sách cố định trong `config/ai-tools.php` (key `context.engines`), ví dụ: Unity (C#), Godot 4 (GDScript), Unreal (C++/Blueprint), Cocos Creator (TypeScript), Phaser 3, Three.js, Defold (Lua), Pygame, "Khác".
- Lựa chọn lưu theo cuộc trò chuyện và nhớ trong `localStorage` cho lần sau.
- Gửi kèm `context.engine` trong request. Server chỉ nhận giá trị có trong config (whitelist), rồi thêm một dòng vào system prompt, ví dụ: "Người dùng dùng Godot 4, trả lời bằng GDScript".

### 5. Chọn tài sản có sẵn

Hộp chọn "📎 Tài sản" có 2 tab:

- **Source game đã mua:** lấy từ `downloadable_link_purchased` của khách. Chỉ lấy tên sản phẩm, mô tả ngắn, mô tả và thuộc tính (engine, thể loại) của sản phẩm. Không đọc file tải về.
- **Kết quả AI trước:** concept, GDD, mô tả asset đã tạo trong `ai_tool_histories` của chính khách (phần văn bản).

Quy tắc:

- Chỉ gửi **id** lên server. Server tự kiểm tra tài sản thuộc về khách đang đăng nhập, rồi tự lấy nội dung, không tin dữ liệu client gửi.
- Chỉ đưa metadata và mô tả vào prompt (giới hạn khoảng 2.000 ký tự cho mỗi tài sản, tối đa 3 tài sản), không đọc code hay file. Phạm vi này do chủ dự án chốt, không mở rộng.
- Tài sản đã chọn hiện thành chip phía trên ô nhập, bấm × để bỏ.

### 6. Lịch sử chat lưu bền

- Migration: thêm vào `ai_tool_histories` cột `session_id` (`char(36)`, nullable, index `(customer_id, session_id)`). Không sửa dữ liệu cũ; các dòng cũ không có `session_id` sẽ không hiện trong danh sách.
- Mỗi lượt chat ghi `session_id`. Tiêu đề cuộc trò chuyện là 60 ký tự đầu của câu hỏi đầu tiên (không gọi thêm AI để đặt tên, nhằm tiết kiệm chi phí).
- API (giữ middleware `auth:sanctum-customer`, `throttle:ai`):
  - `GET /api/v1/ai-chat/sessions`: sửa thành nhóm theo `session_id`, trả `session_id`, `title`, `last_message_at`, `message_count`, phân trang 20.
  - `GET /api/v1/ai-chat/sessions/{session_id}`: các tin nhắn của cuộc trò chuyện, chỉ của chính khách.
  - `DELETE /api/v1/ai-chat/sessions/{session_id}`: xóa cuộc trò chuyện của chính khách.
- Tiếp tục một cuộc trò chuyện cũ khi cache đã hết hạn: `AiToolsProxyService::chat()` dựng lại ngữ cảnh từ DB (10 tin gần nhất, theo `chat.history_messages`).
- Trang nhớ `sessionId` đang mở theo URL (`/ai?c={session_id}`), nên tải lại trang không mất cuộc trò chuyện.

### 7. Dịch và nội dung

Thêm/sửa key `lamgame.nav.ai` (giá trị "AI For Game"), `lamgame.aichat.*` cho vi, en, de (theo các file lang hiện có). Bỏ các key không còn dùng của dropdown cũ.

## Việc cần làm

- [ ] Sửa menu ở `nav-redesign.blade.php` và `components/v2/header.blade.php` (desktop và mobile) thành một mục "AI For Game" trỏ `/ai`; xóa mục trùng trong "Giải trí".
- [ ] `/ai` render màn hình hỏi; `/ai-tools/dashboard` redirect 301 về `/ai`; `noindex` cho `/ai`; kiểm tra `GenerateSitemap` không đưa `/ai` vào sitemap.
- [ ] Luồng khách chưa đăng nhập: giữ câu hỏi qua `sessionStorage`, quay lại `/ai` sau khi đăng nhập.
- [ ] Migration `session_id` cho `ai_tool_histories`; ghi `session_id` trong `directChat()` và `chatFailed()`.
- [ ] Sửa `sessions()`, thêm API xem và xóa cuộc trò chuyện; dựng lại ngữ cảnh từ DB khi cache hết hạn.
- [ ] Config `context.engines`; nhận `context.engine` và `context.assets[]` trong `AiChatController::message`, validate whitelist và quyền sở hữu, thêm vào system prompt.
- [ ] API liệt kê tài sản của khách cho hộp chọn (`GET /api/v1/ai-chat/assets`).
- [ ] Viết lại giao diện màn hình hỏi theo bố cục ở trên (giữ chỉ báo T-016, khóa ô nhập khi đang chờ, timeout 100 giây của T-015).
- [ ] Nút "Dùng thử ngay" trên landing `/ai-tools` dẫn tới `/ai`.
- [ ] Dịch vi/en/de.
- [ ] Test: feature test cho các API sessions (chỉ thấy và xóa được của mình), whitelist engine, tài sản không thuộc khách bị từ chối; `node --check` phần script; `view:cache`, `route:cache`, restart `lg-php`, `smoke-check.sh`.
- [ ] Cập nhật `docs/ai/README.md` (flow lịch sử và ngữ cảnh).

## Tiêu chí nghiệm thu

- [ ] Menu desktop và mobile, ở cả 2 layout, chỉ có một mục "AI For Game"; bấm vào là thấy ô hỏi, không qua trang trung gian khi đã đăng nhập.
- [ ] Không còn link `/ai-tools#gdd|#asset|#name|#story` trong menu.
- [ ] Gửi câu hỏi, tải lại trang: cuộc trò chuyện vẫn còn. Mở lại một cuộc trò chuyện từ hôm trước và hỏi tiếp: AI nhớ được ngữ cảnh.
- [ ] Danh sách lịch sử chỉ có cuộc trò chuyện của chính khách; xóa được.
- [ ] Chọn "Godot 4" thì câu trả lời có code GDScript; chọn một source game đã mua thì câu trả lời nhắc đúng sản phẩm đó.
- [ ] Gửi id tài sản của người khác hoặc engine ngoài danh sách thì bị từ chối (422/403), không lộ dữ liệu.
- [ ] Màn hình dùng tốt ở chiều rộng 375 px.
- [ ] `/ai-tools/dashboard` trả 301 về `/ai`; `/ai-tools` vẫn 200 và vẫn trong sitemap.

## Rủi ro và lưu ý

- Header dùng chung toàn site: sau khi sửa, kiểm tra trang chủ, marketplace, blog trên desktop và mobile.
- Đưa tài sản vào prompt làm tăng token. Giới hạn số tài sản và độ dài; theo dõi `tokens_input` trong `ai_tool_histories` (liên quan T-109).
- Không đổi cách tính quota (vẫn `ai_concept`, mỗi lượt gửi trừ 1).
- Deploy thủ công theo `runbooks/MANUAL-BUILD.md`, commit `[skip ci]`. Có migration: backup DB trước (`scripts/backup-db.sh`).

---
Tài liệu gốc: [README](../README.md) | [Đánh giá](../00-ASSESSMENT.md) | [Danh sách task](../TASKS.md)
