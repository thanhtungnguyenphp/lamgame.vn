# Chức năng AI của lamgame.vn: luồng vận hành và mã

Tài liệu cho người vận hành và lập trình viên. Cập nhật: 02/12/2026 (T-004, T-014).

**Trạng thái production (03/12/2026):** OpenRouter đã bật (`OPENROUTER_API_KEY`, `AI_CHAT_DRIVER=direct`), credit khoảng 50 USD. Đã thử qua HTTP thật: chat gói free trả lời trong 8-13 giây bằng model free, concept khoảng 16 giây. Model `google/gemma-4-31b-it:free` đã bỏ khỏi chuỗi vì bị chặn bởi cài đặt Privacy của tài khoản OpenRouter (xem bảng xử lý lỗi).

Lamgame có hai tính năng AI dùng chung hạn mức và lịch sử:

| Tính năng | Người dùng thấy ở | API | Chạy qua |
|---|---|---|---|
| **AI Tools** (concept, codegen, debug, test, review, GDD, asset) | các form AI Tools | `POST /api/v1/ai-tools/{tool}` | `AiToolsProxyService::execute()` gọi trực tiếp nhà cung cấp model |
| **AI Chat** | `/ai-tools/dashboard` | `POST /api/v1/ai-chat/message` | `AI_CHAT_DRIVER=ohha`: dịch vụ `lg-ohha-ai`; `AI_CHAT_DRIVER=direct`: cùng chuỗi model với AI Tools |

## 1. Bật OpenRouter (việc của người vận hành)

1. Lấy API key tại https://openrouter.ai/settings/keys. Nạp một ít credit (model `:free` vẫn cần key; tài khoản có credit được hạn mức model free cao hơn).
2. Thêm vào `/data/www/lamgame.vn/.env`:
   ```env
   OPENROUTER_API_KEY=sk-or-v1-...
   AI_CHAT_DRIVER=direct
   ```
   `AI_CHAT_DRIVER=direct` để chat trong dashboard dùng OpenRouter thay vì `lg-ohha-ai` (đang hỏng vì dùng Gemini hết tiền).
3. Nạp cấu hình, restart và kiểm tra:
   ```bash
   docker exec lg-php php artisan config:cache && docker restart lg-php lg-queue
   docker exec lg-php php artisan ai:health-check          # kiểm tra key và credit, không tốn token
   docker exec lg-php php artisan ai:health-check --deep   # thêm 1 câu hỏi thật tới model đầu chuỗi free
   ```
   Kết quả đúng: `tools OK openrouter ... (còn $<số tiền>)`, và với `--deep` thêm dòng `model OK <model đầu chuỗi free>`. `ai:health-check` gọi thẳng nhà cung cấp, **không** đi qua API web; để kiểm tra cả đường web, xem mục 5 "Thử đầu cuối qua HTTP".
   **Bắt buộc restart** sau `config:cache`: `bootstrap/cache/config.php` là file PHP và production đặt `opcache.validate_timestamps=0`, nên php-fpm dùng bản cũ cho tới khi restart. Thứ tự đầy đủ sau mỗi lần sửa `.env`:
   ```bash
   docker exec lg-php php artisan config:cache && docker restart lg-php lg-queue
   docker exec lg-php php artisan ai:health-check
   ```

Quay lại cấu hình cũ: xóa hoặc để trống `OPENROUTER_API_KEY`, đặt `AI_CHAT_DRIVER=ohha`, chạy `config:cache` rồi restart `lg-php lg-queue`.

## 2. Chọn model theo gói

### 2.1 Cơ chế

Mỗi gói có hai **chuỗi model**: `default` (concept, GDD, asset, chat) và `code` (codegen, debug, test, review). Một yêu cầu thử lần lượt từng model trong chuỗi:

```
model 1 ──trả lời──▶ xong (ghi model, token, chi phí thật)
   │ lỗi / 429 / câu trả lời rỗng / OpenRouter trả object "error"
   ▼
model 2 ──trả lời──▶ xong
   │ lỗi
   ▼
model 3 ... ──hết chuỗi──▶ báo "Dịch vụ AI đang tạm gián đoạn. Lượt dùng của bạn không bị trừ"
                           và ghi lỗi của TỪNG model vào ai_tool_histories.error_message
```

- Mỗi model OpenRouter chỉ thử **một lần** rồi chuyển tiếp; model `:free` bị cắt sau 20 giây. Lỗi các lần thử thất bại được ghi vào `ai_tool_histories.metadata.attempt_errors` kể cả khi model sau trả lời được.
- Model OpenRouter chỉ thử **một lần** rồi chuyển tiếp (model free hết hạn mức ngày sẽ trả 429; thử lại chỉ thêm độ trễ). Nhà cung cấp cũ (Gemini, OpenAI trực tiếp) thử `AI_PROVIDER_ATTEMPTS` lần (mặc định 2).
- Model không có API key được bỏ qua ngay.
- Gói **dùng thử/Free bắt đầu bằng model free**, hết free mới sang model trả phí rẻ. Gói cao hơn dùng model mạnh hơn, rẻ hơn làm dự phòng.
- **Không có `OPENROUTER_API_KEY`:** dùng cấu hình cũ `config('ai-tools.models')` (một model mỗi gói, hiện là `gemini-2.5-flash`) cộng `fallback_models`.

### 2.2 Chuỗi hiện tại

Giá USD cho 1 triệu token (vào / ra), lấy từ `https://openrouter.ai/api/v1/models` ngày 02/12/2026. Giá thay đổi thường xuyên, kiểm tra lại trước khi điều chỉnh.

| Gói (giá gói) | Hạn mức chính mỗi tháng | `default` (thứ tự thử) | `code` (thứ tự thử) |
|---|---|---|---|
| **free** (0 USD) | 3 lượt concept/chat; code: 0 | `nvidia/nemotron-3.5-lightning:free` (0) → `deepseek/deepseek-v4.1-flash` (0,051 / 0,48) → `openai/gpt-4.1-nano` (0,10 / 0,40) | `nvidia/nemotron-3.5-lightning:free` → `qwen/qwen3-coder-next` → `deepseek/deepseek-v4.1-flash` |
| **basic** (5 USD, đang tắt) | 30 concept, 15 codegen | `deepseek/deepseek-v4.1-flash` → `openai/gpt-4.1-nano` → `nvidia/nemotron-3.5-lightning:free` | `qwen/qwen3-coder-next` (0,12 / 0,80) → `deepseek/deepseek-v4.1-flash` |
| **pro** (9 USD) | 100 concept, 50 codegen, 30 debug | `deepseek/deepseek-v3.2` (0,26 / 0,38) → `deepseek/deepseek-v4.1-flash` | `qwen/qwen3-coder-next` (0,12 / 0,80) → `deepseek/deepseek-v3.2` |
| **studio** (29 USD) | không giới hạn (`-1`) | `openai/gpt-5-mini` (0,25 / 2,00) → `deepseek/deepseek-v3.2` | `anthropic/claude-sonnet-4.6` (3,00 / 15,00) → `qwen/qwen3-coder-next` |
| enterprise, business | như studio (`chain_aliases`) | | |

Hạn mức lấy từ cột `features` của bảng `subscription_plans`.

**Ước tính chi phí một yêu cầu** (khoảng 1.000 token vào, 2.000 token ra): free 0 USD; gpt-4.1-nano ~0,0009; deepseek-v4.1-flash ~0,001; deepseek-v3.2 ~0,001; qwen3-coder-next ~0,0017; gpt-5-mini ~0,004; claude-sonnet-4.6 ~**0,033**.

**Lưu ý chi phí gói studio:** không giới hạn lượt và chuỗi `code` bắt đầu bằng `claude-sonnet-4.6`. Khoảng 880 yêu cầu code/tháng đã bằng giá gói 29 USD. Theo dõi `cost_usd` theo khách (T-109) và cân nhắc đặt giới hạn cho studio hoặc đổi model đầu chuỗi.

### 2.3 Đổi model mà không sửa mã

Đặt biến môi trường (danh sách cách nhau bằng dấu phẩy, thử theo thứ tự), rồi `config:cache` và restart `lg-php lg-queue`:

```env
AI_CHAIN_FREE_DEFAULT=nvidia/nemotron-3.5-lightning:free,deepseek/deepseek-v4.1-flash
AI_CHAIN_FREE_CODE=...
AI_CHAIN_BASIC_DEFAULT=...   AI_CHAIN_BASIC_CODE=...
AI_CHAIN_PRO_DEFAULT=...     AI_CHAIN_PRO_CODE=...
AI_CHAIN_STUDIO_DEFAULT=...  AI_CHAIN_STUDIO_CODE=...
```

Id model lấy ở https://openrouter.ai/models (dạng `hãng/model`, model miễn phí có hậu tố `:free`). Kiểm tra id có tồn tại:
```bash
curl -s https://openrouter.ai/api/v1/models | python3 -c "import sys,json; ids={m['id'] for m in json.load(sys.stdin)['data']}; print('nvidia/nemotron-3.5-lightning:free' in ids)"
```
Mỗi khi danh sách model free của OpenRouter thay đổi (model free có thể bị gỡ), cập nhật chuỗi free. Nếu tất cả model free bị gỡ, model trả phí rẻ ở cuối chuỗi free vẫn trả lời.

Các biến khác: `OPENROUTER_TIMEOUT` (90 giây), `OPENROUTER_FREE_TIMEOUT` (20 giây, cho model `:free`), `OPENROUTER_REASONING_EFFORT` (`off` = tắt suy luận, mặc định; hoặc `minimal`, `low`, `medium`, `high`; để trống để model tự quyết), `OPENROUTER_TITLE`, `OPENROUTER_REFERER` (hiện trong thống kê của OpenRouter), `AI_CHAT_HISTORY_MESSAGES` (10), `AI_CHAT_HISTORY_TTL` (120 phút), `AI_CHAT_MAX_TOKENS` (1536).

## 3. Luồng một yêu cầu

### 3.1 AI Tools: `POST /api/v1/ai-tools/concept` (tương tự cho các tool khác)

```
Trình duyệt / app ── Bearer token (guard sanctum-customer)
  │
  ├─ middleware: auth:sanctum-customer → throttle:ai (limiter "ai" trong AppServiceProvider: 30 yêu cầu/phút/khách)
  ▼
AiToolsController::concept()      kiểm tra dữ liệu vào (prompt 10-2000 ký tự, ...)
  ▼
AiToolsProxyService::execute($customerId, 'concept', $prompt, $options)
  1. quota_map: concept → ai_concept
  2. SubscriptionService::ensurePlan()   khách chưa có gói → kích hoạt gói Free
  3. SubscriptionService::checkQuota()   hết lượt → 403 quota_exceeded (kèm gợi ý nâng gói)
  4. resolveChain()                      chuỗi model theo gói và loại tác vụ
  5. buildSystemPrompt('concept')        prompt hệ thống theo tool
  6. AiToolHistory::create(status=pending)
  7. callLLMWithFallback(chuỗi, ...)     thử từng model (mục 2.1)
       └ callLLM() → callOpenRouter()   POST {base_url}/chat/completions
  8a. thành công: history = completed (model thật, token, cost_usd từ OpenRouter)
                  useQuota() trừ 1 lượt → trả { response, model_used, quota_remaining, ... }
  8b. thất bại:   history = failed + error_message của từng model
                  AiErrorReporter::report() (log + Sentry) → 502 ai_service_unavailable, KHÔNG trừ lượt
```

### 3.2 AI Chat: `POST /api/v1/ai-chat/message`

```
/ai  (màn hình AI For Game, LamGamePageController::aiChat, T-017)
  đã đăng nhập: tạo token Sanctum "ai-tools" hạn 12 giờ, nhúng vào trang; JS gọi API với Bearer token
  khách: thấy màn hình, gõ được; bấm gửi → lưu câu hỏi vào sessionStorage → /ai?login=1 → /auth/login
         → đăng nhập xong quay lại /ai, câu hỏi được điền lại (không tự gửi)
  /ai-tools/dashboard → 301 về /ai
  ▼
AiChatController::message()  ── auth:sanctum-customer, throttle:ai
  body: message, session_id?, context.engine?, context.assets[]? (tối đa 3, "product:{id}" | "result:{id}")
  1. validate: engine phải có trong config ai-tools.context.engines → 422
  2. ensurePlan() + checkQuota('ai_chat')        hết lượt → 403 quota_exceeded
     (T-020: hạn mức riêng của chat; Free 30, Pro 500, Studio/Enterprise không giới hạn mỗi tháng)
  3. AiChatContextService::buildContext(): kiểm tra tài sản thuộc khách (→ 422), dựng thêm system prompt
  4. AI_CHAT_DRIVER
     ├─ direct → AiToolsProxyService::chat()
     │            lịch sử: cache "ai_chat:{customer}:{session_id}", giữ 10 tin gần nhất, 120 phút;
     │            cache hết hạn thì dựng lại từ ai_tool_histories theo session_id (T-017)
     │            chuỗi model "default" của gói (mục 2.2)
     │            ghi ai_tool_histories (tool_type=chat, session_id, model thật, token, cost,
     │            metadata.context = {engine, assets})
     └─ ohha   → POST {II_AGENT_URL}/api/chat (lg-ohha-ai, X-API-Key = OHHA_API_KEY)
  3a. thành công: useQuota() → { session_id, response, events, model_used }
  3b. thất bại:  chatFailed(): ghi history failed + error_message, báo lỗi → 502, không trừ lượt
```

`POST /api/v1/ai-chat/stream` (SSE) chỉ đi qua `lg-ohha-ai` và chưa hỗ trợ `direct`. Màn hình AI For Game không dùng endpoint này (chủ dự án chốt không làm streaming).

#### Ngữ cảnh: engine và tài sản (T-017)

Phạm vi do chủ dự án chốt: **chỉ tài sản của chính khách, chỉ mô tả**. Không đọc code, file, link tải; không dùng dữ liệu hệ thống hay của khách khác.

| Loại | Nguồn | Nội dung đưa vào prompt |
|---|---|---|
| Engine | bảng `ai_engines` (T-018), dự phòng `config('ai-tools.context.engines')` khi bảng rỗng | `prompt_hint` của engine; trống thì "The user develops with {name}... give code in {language}" |
| `product:{product_id}` | sản phẩm trong đơn của khách có `orders.status` = `processing` hoặc `completed` | tên, engine, platform, genre, features, mô tả ngắn và mô tả (`product_flat`, theo locale, dự phòng `vi`) |
| `result:{id}` | `ai_tool_histories` của khách, `tool_type` khác `chat`, `status = completed` | yêu cầu và phần văn bản kết quả |

Mỗi tài sản cắt còn `context.max_asset_chars` (2.000) ký tự và được bọc trong `<asset>`, kèm câu dặn model coi đây là dữ liệu, không phải lệnh.

#### Lịch sử chat (T-017)

| Endpoint | Việc |
|---|---|
| `GET /api/v1/ai-chat/sessions` | danh sách cuộc trò chuyện của khách: `session_id`, `title` (60 ký tự đầu câu hỏi đầu tiên), `message_count`, `started_at`, `last_message_at`; phân trang 20 |
| `GET /api/v1/ai-chat/sessions/{session_id}` | các lượt hỏi đáp (lượt lỗi trả `response = null`) và `context` gần nhất; không phải của khách → 404 |
| `DELETE /api/v1/ai-chat/sessions/{session_id}` | xóa cuộc trò chuyện và cache ngữ cảnh |
| `GET /api/v1/ai-chat/assets` | danh sách engine và tài sản khách gắn được (`products`, `results`) |

#### Thư viện prompt (T-018)

- **Dữ liệu:** `ai_prompt_categories`, `ai_prompt_templates`, `ai_engines`. Cột văn bản là JSON theo locale (`vi`, `en`, `de`); thiếu locale thì lấy `en`, rồi `vi` (`HasLocalizedJson::localized()`).
- **Cache:** `AiPromptLibrary` cache 10 phút với key `ai:engines:v1` và `ai:prompts:v1:{locale}`. Ghi dữ liệu xong phải gọi `AiPromptLibrary::flush()`; API quản lý (T-019) sẽ gọi hàm này.
- **Seed:** `php artisan db:seed --class=AiPromptLibrarySeeder --force`. Chạy lại an toàn: chỉ tạo dòng còn thiếu theo `slug`, không ghi đè nội dung đã sửa. `AI_PROMPTS_OVERWRITE=1` thì ghi đè. Danh sách để duyệt: [PROMPT-LIBRARY.md](PROMPT-LIBRARY.md).
- **Trang `/ai`:**
  - Server nhúng sẵn thư viện vào trang, không gọi API.
  - Màn hình chào hiện tối đa 3 prompt `is_featured`.
  - Nút "✨ Prompt mẫu" mở bảng chọn: tab theo nhóm, ô tìm kiếm, lọc theo engine đang chọn (prompt có `engines` rỗng thì hiện với mọi engine).
  - Chọn mẫu thì nội dung được điền vào ô nhập (thay `{engine}`, bôi chọn `[ngoặc vuông]` đầu tiên), không tự gửi.
  - Nút "💡 Cách hỏi hiệu quả" mở 7 mẹo (`lamgame.aichat.guide_items`).
- **Đếm lượt dùng:** request chat gửi `prompt_template_id`. Server kiểm tra mẫu tồn tại, đang bật, chưa xóa (sai thì 422). Câu trả lời thành công thì `usage_count` tăng 1, id được ghi vào `metadata.prompt_template_id`.

| Endpoint (Sanctum khách) | Việc |
|---|---|
| `GET /api/v1/ai-chat/prompts?engine=&category=&q=` | nhóm và prompt theo locale hiện tại |
| `GET /api/v1/ai-chat/engines` | engine đang bật |

#### API quản lý cho app riêng (T-019)

`/api/manage/ai/*` với header `X-Api-Key`: CRUD prompt, nhóm, engine; nhập/xuất JSON; xem tài sản và lịch sử chat của khách; ẩn kết quả AI; thống kê. Xem [MANAGE-API.md](MANAGE-API.md). Kết quả AI bị ẩn (`ai_tool_histories.is_hidden`) không hiện trong hộp chọn tài sản và bị từ chối khi gắn làm ngữ cảnh.

Màn hình giữ cuộc trò chuyện đang mở trên URL `/ai?c={session_id}`, nên tải lại trang không mất. Các dòng chat cũ trước 03/12/2026 không có `session_id` nên không hiện trong lịch sử.

### 3.3 Các endpoint khác

| Endpoint | Việc |
|---|---|
| `GET /api/v1/ai-tools/dashboard` | gói, hạn mức từng tính năng, số lượt đã dùng |
| `GET /api/v1/ai-tools/history`, `/history/{id}` | lịch sử của khách (phân trang 20) |
| `GET /api/v1/ai-chat/config` | cấu hình chat (đường `ohha`) |
| `GET /ai-tools`, `/ai-tools/subscribe` | trang giới thiệu và chọn gói (PayPal cho gói trả phí) |
| `GET /ai` | màn hình AI For Game (mục menu duy nhất, `noindex`) |
| `GET /ai-tools/dashboard` | 301 về `/ai` |

## 4. Mã nguồn

| File | Vai trò |
|---|---|
| `config/ai-tools.php` | toàn bộ cấu hình: `openrouter` (key, chuỗi model, alias gói), `chat` (driver, lịch sử), `models` và `fallback_models` (cấu hình cũ), `max_tokens` theo tool, `quota_map` tool → tính năng hạn mức, `rate_limit` |
| `app/Services/AiToolsProxyService.php` | lõi: `execute()`, `chat()`, `resolveChain()`, `callLLMWithFallback()`, `callLLM()` (Gemini, DeepSeek, Anthropic, OpenAI trực tiếp), `callOpenRouter()`, `probe()`, `probeOpenRouterKey()`, `estimateCost()` |
| `app/Services/AI/AiErrorReporter.php` | che API key trong thông điệp, ghi log, gửi Sentry tối đa 1 lần/10 phút cho mỗi nguồn |
| `app/Services/SubscriptionService.php` | `getUserPlan()`, `ensurePlan()`, `checkQuota()`, `useQuota()`, `subscribeFree()`, PayPal |
| `app/Models/SubscriptionUsage.php` | đếm lượt dùng theo `user_id`, `feature`, `period` (tháng `Y-m`) |
| `app/Http/Controllers/Api/AiToolsController.php` | các endpoint AI Tools, validate dữ liệu vào |
| `app/Http/Controllers/Api/AiChatController.php` | AI Chat: `message()` (2 driver), `stream()`, `config()`, `sessions()`, `sessionShow()`, `sessionDestroy()`, `assets()` |
| `app/Http/Controllers/Api/AiManage/` (`AiManagePromptController`, `AiManageDataController`, `RespondsForManage`), `routes/api-ai-manage.php` | API quản lý (T-019); nhật ký `storage/logs/ai-manage-*.log` |
| `app/Services/AI/AiPromptLibrary.php` | engine và thư viện prompt có cache: `engines()`, `library()`, `featured()`, `flush()` (T-018) |
| `app/Models/AiEngine.php`, `AiPromptCategory.php`, `AiPromptTemplate.php`, `Concerns/HasLocalizedJson.php` | model thư viện prompt |
| `database/seeders/AiPromptLibrarySeeder.php`, `database/seeders/data/ai_prompt_library.php` | dữ liệu ban đầu: 8 engine, 8 nhóm, 24 prompt |
| `app/Services/AI/AiChatContextService.php` | engine và tài sản của khách: `engines()`, `assetsFor()`, `buildContext()` (kiểm tra quyền sở hữu) |
| `app/Providers/AppServiceProvider.php` (`RateLimiter::for('ai')`) | giới hạn `throttle:ai`: 30 yêu cầu/phút/khách, JSON 429. Laravel đọc `throttle:ai` là limiter tên `ai`; `app/Http/Middleware/AiRateLimit.php` và alias `throttle:ai` trong `bootstrap/app.php` không được dùng. Thiếu limiter này thì mọi request AI trả 500 (lỗi gặp ngày 03/12/2026). |
| `app/Console/Commands/AiHealthCheck.php` | `ai:health-check`, chạy mỗi 15 phút (`bootstrap/app.php`), cảnh báo khi đổi trạng thái |
| `app/Http/Controllers/LamGamePageController.php` | trang `/ai-tools`, `/ai` (`aiChat()`, tạo token 12 giờ), `/ai-tools/dashboard` (301), `/ai-tools/subscribe` |
| `resources/views/lamgame/pages/ai-for-game.blade.php` | màn hình AI For Game: lịch sử, chat, chọn engine, gắn tài sản; Markdown qua `marked` + `DOMPurify` |
| `resources/views/partials/nav-redesign.blade.php`, `resources/views/components/v2/header.blade.php` | mục menu "AI For Game" (`lamgame.nav.ai`) |
| `routes/api/ai-tools.php`, `routes/api/ai-chat.php` (nạp từ `routes/api.php`) | khai báo route API và middleware; trang web ở `routes/web.php` |

### Dữ liệu

| Bảng | Nội dung |
|---|---|
| `ai_tool_histories` | mỗi yêu cầu một dòng: `tool_type`, `session_id` (chat, từ T-017), `is_hidden` (T-019), `model_used` (tối đa 120 ký tự), `prompt`, `response`, `tokens_input`, `tokens_output`, `cost_usd` (từ OpenRouter `usage.cost`; model `:free` là 0), `duration_ms`, `status` (`pending`, `completed`, `failed`), `error_message` |
| `ai_engines`, `ai_prompt_categories`, `ai_prompt_templates` | thư viện prompt (T-018); `ai_prompt_templates` có `usage_count` và xóa mềm |
| `subscription_plans` | gói và `features` (hạn mức; `-1` = không giới hạn, `0` = không có) |
| `user_subscriptions` | gói của khách (`status = active`) |
| `subscription_usages` | lượt đã dùng theo tháng |

## 5. Vận hành và xử lý sự cố

### Theo dõi
```bash
docker exec lg-php php artisan ai:health-check            # trạng thái hiện tại
tail -n 20 storage/logs/ai-health.log                     # kết quả các lần chạy theo lịch
grep '"AI failure"' storage/logs/laravel-$(date +%F).log  # lỗi chi tiết hôm nay
```
Thống kê nhanh trong 7 ngày:
```sql
SELECT DATE(created_at) d, status, model_used, COUNT(*) n, ROUND(SUM(cost_usd), 4) usd
FROM ai_tool_histories WHERE created_at > NOW() - INTERVAL 7 DAY
GROUP BY d, status, model_used ORDER BY d DESC, n DESC;
```

### Thử đầu cuối qua HTTP
`ai:health-check` không kiểm tra route, xác thực và middleware. Sau khi sửa mã AI, thử qua `https://lamgame.vn` với token tạm của một khách thử (tạo bằng `$customer->createToken('e2e-test', ['*'], now()->addMinutes(30))` trong `php artisan tinker`), gọi `GET /api/v1/ai-tools/dashboard`, `POST /api/v1/ai-tools/concept`, `POST /api/v1/ai-chat/message` với header `Authorization: Bearer <token>` và `Accept: application/json`, rồi xóa token, các dòng `ai_tool_histories` và `subscription_usages` vừa tạo.

### Bảng xử lý lỗi

| Dấu hiệu trong `error_message` hoặc health check | Nguyên nhân | Xử lý |
|---|---|---|
| `HTTP 401` từ `openrouter` | key sai hoặc bị thu hồi | đổi `OPENROUTER_API_KEY`, `config:cache`, restart `lg-php lg-queue` |
| `HTTP 402` hoặc health check báo `hết hạn mức` | hết credit OpenRouter | nạp credit tại openrouter.ai |
| `HTTP 429 ... free-models-per-day` ở model `:free` | hết lượt free trong ngày | tự chuyển sang model trả phí kế tiếp; nạp credit để tăng hạn mức free |
| `HTTP 404 No endpoints found` | model bị gỡ hoặc đổi id | sửa chuỗi (mục 2.3) |
| `HTTP 404 0 endpoints ... matching your guardrail restrictions and data policy` (thường ở model `:free`) | cài đặt Privacy của tài khoản OpenRouter chặn endpoint có thể lưu hoặc dùng dữ liệu | OpenRouter > Settings > Privacy, cho phép endpoint free (cân nhắc chính sách dữ liệu), hoặc bỏ model khỏi chuỗi |
| `empty answer (finish_reason=length)` | model dùng hết token cho phần suy nghĩ (gặp ngày 03/12/2026 với `effort: low`) | giữ `OPENROUTER_REASONING_EFFORT=off` (mặc định), hoặc tăng `max_tokens`, hoặc đổi model |
| `bỏ qua, chưa cấu hình API key` | model của nhà cung cấp không có key | thêm key hoặc bỏ model khỏi chuỗi |
| `gemini-2.5-flash: HTTP 402 ... prepayment credits are depleted` | đang dùng cấu hình cũ (không có `OPENROUTER_API_KEY`), Gemini hết tiền | bật OpenRouter (mục 1) hoặc nạp tiền Gemini |
| `ohha-core: HTTP 500` | `lg-ohha-ai` lỗi (đang dùng Gemini hết tiền) | đặt `AI_CHAT_DRIVER=direct` |
| mọi request AI trả 500, log có `Rate limiter [...::ai] is not defined` | limiter `ai` không được nạp (ví dụ `AppServiceProvider` bị sửa) | kiểm tra `RateLimiter::for('ai')` trong `AppServiceProvider::boot()` |
| khách báo "Tính năng này không có trong gói của bạn" | gói không có tính năng đó (ví dụ Free không có codegen) | đúng thiết kế; nâng gói |

### Thêm một nhà cung cấp hoặc model trực tiếp
- Model qua OpenRouter: chỉ cần thêm id vào chuỗi (mục 2.3).
- Nhà cung cấp gọi trực tiếp: thêm nhánh trong `AiToolsProxyService::callLLM()` (nhận diện theo tiền tố id), thêm key trong `config/ai-tools.php` và trong `providerConfigured()`. Id có dấu `/` luôn đi qua OpenRouter, nên id trực tiếp không được chứa `/`.

### An toàn
- API key không bao giờ được ghi vào log hay `error_message` (`AiErrorReporter::sanitize()`).
- Lượt dùng chỉ bị trừ khi có câu trả lời.
- Token Sanctum của dashboard hết hạn sau 12 giờ; `sanctum:prune-expired --hours=24` chạy 03:45 hằng ngày.
- `prompt` và `response` của khách được lưu trong `ai_tool_histories`; cần nêu trong chính sách bảo mật (T-104).

## 6. Việc còn mở

- `stream()` của AI Chat chưa có driver `direct`: người dùng chờ 8-13 giây mới thấy chữ đầu tiên. Làm streaming (SSE) sẽ cải thiện trải nghiệm rõ nhất.
- Theo dõi chi phí theo khách và giới hạn cho gói studio: T-109.
- Thông báo trên giao diện khi AI hỏng (dựa vào kết quả `ai_health:last` trong cache).
- `lg-ohha-ai` (dự án `ailamgamevn`) vẫn dùng Gemini đã hết tiền; nếu còn dùng driver `ohha` cần sửa ở dự án đó.
