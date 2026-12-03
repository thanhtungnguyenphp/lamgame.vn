<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiPromptTemplate;
use App\Models\AiToolHistory;
use App\Services\AI\AiChatContextService;
use App\Services\AI\AiErrorReporter;
use App\Services\AI\AiPromptLibrary;
use App\Services\AiToolsProxyService;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiChatController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptionService,
        private AiToolsProxyService $proxyService,
        private AiChatContextService $contextService,
        private AiPromptLibrary $promptLibrary,
    ) {}

    /**
     * POST /api/v1/ai-chat/message
     * Proxy chat message to OHHA Core server with auth + quota check.
     */
    public function message(Request $request): JsonResponse
    {
        $request->validate([
            'message'          => 'required|string|min:1|max:5000',
            'session_id'       => ['nullable', 'string', 'max:36', 'regex:/^[A-Za-z0-9-]+$/'],
            'persona'          => 'nullable|string|in:default,game,secretary,advisor',
            'context'          => 'nullable|array',
            'context.engine'   => ['nullable', 'string', Rule::in(array_keys($this->contextService->engines()))],
            'context.assets'   => 'nullable|array|max:'.(int) config('ai-tools.context.max_assets', 3),
            'context.assets.*' => ['string', 'regex:/^(product|result):\d+$/'],
            // T-018: the library prompt the question started from (active, not deleted).
            'prompt_template_id' => ['nullable', 'integer', Rule::exists('ai_prompt_templates', 'id')->where('is_active', true)->whereNull('deleted_at')],
        ]);

        $customer = $request->user();
        $this->subscriptionService->ensurePlan($customer->id);
        $quota = $this->subscriptionService->checkQuota($customer->id, 'ai_chat');

        if (!$quota['allowed']) {
            app(\App\Services\Analytics\FunnelTracker::class)->record('ai_quota_reached', $request, ['item_type' => 'tool', 'item_id' => 'chat']); // T-005

            return response()->json([
                'error'   => 'quota_exceeded',
                'message' => 'Bạn đã hết lượt chat AI tháng này. Vui lòng nâng cấp gói.',
                'quota'   => $quota,
            ], 403);
        }

        // T-014: AI_CHAT_DRIVER=direct answers through the plan's OpenRouter model chain instead of lg-ohha-ai.
        if (config('ai-tools.chat.driver') === 'direct') {
            return $this->directChat($customer->id, $request);
        }

        $ohhaUrl = config('ai-tools.ii_agent.url');
        $timeout = config('ai-tools.ii_agent.timeout', 120);

        try {
            $response = Http::timeout($timeout)
                ->retry(
                    max(1, (int) config('ai-tools.ii_agent.attempts', 2)),
                    max(0, (int) config('ai-tools.ii_agent.retry_delay_ms', 300)),
                    throw: false,
                )
                ->withHeaders(['X-API-Key' => config('ai-tools.ohha_api_key', '')])
                ->post("{$ohhaUrl}/api/chat", [
                    'message'    => $request->input('message'),
                    'session_id' => $request->input('session_id'),
                    'persona'    => $request->input('persona', 'game'),
                ]);

            if (!$response->successful()) {
                return $this->chatFailed($customer->id, $request->input('message'), 'ohha-core: '.AiErrorReporter::describeResponse($response));
            }

            $data = $response->json();

            // Save to history
            AiToolHistory::create([
                'customer_id' => $customer->id,
                'tool_type'   => 'chat',
                'session_id'  => isset($data['session_id']) ? mb_substr((string) $data['session_id'], 0, 36) : null,
                'model_used'  => 'ohha-core',
                'prompt'      => $request->input('message'),
                'response'    => $data['response'] ?? '',
                'status'      => 'completed',
            ]);

            // Consume quota
            $this->subscriptionService->useQuota($customer->id, 'ai_chat');

            return response()->json([
                'session_id' => $data['session_id'] ?? null,
                'response'   => $data['response'] ?? '',
                'events'     => $data['events'] ?? [],
            ]);
        } catch (\Exception $e) {
            return $this->chatFailed($customer->id, $request->input('message'), 'ohha-core: '.$e->getMessage());
        }
    }

    /**
     * Chat through the model chain (T-014). Same response shape as the lg-ohha-ai path.
     */
    private function directChat(int $customerId, Request $request): JsonResponse
    {
        $message = (string) $request->input('message');
        $sessionId = $request->input('session_id') ?: (string) \Illuminate\Support\Str::uuid();
        $engine = $request->input('context.engine');
        $assets = array_values((array) $request->input('context.assets', []));

        // T-017: engine and the customer's own assets (descriptions only). Throws 422 for foreign assets.
        $context = $this->contextService->buildContext($customerId, $engine, $assets);
        $templateId = $request->filled('prompt_template_id') ? (int) $request->input('prompt_template_id') : null;
        $meta = array_filter([
            'context'            => array_filter(['engine' => $engine, 'assets' => $assets]),
            'prompt_template_id' => $templateId,
        ]);

        try {
            $result = $this->proxyService->chat($customerId, $message, $sessionId, (string) $request->input('persona', 'game'), $context);
        } catch (\Throwable $e) {
            $error = 'direct: '.$e->getMessage();
            $model = implode(',', array_slice($this->proxyService->resolveChain($customerId, 'chat'), 0, 3));

            return $this->chatFailed($customerId, $message, $error, $model, $sessionId, $meta);
        }

        AiToolHistory::create([
            'customer_id'   => $customerId,
            'tool_type'     => 'chat',
            'session_id'    => $result['session_id'],
            'model_used'    => $result['model_used'],
            'prompt'        => $message,
            'response'      => $result['response'],
            'tokens_input'  => $result['tokens_input'],
            'tokens_output' => $result['tokens_output'],
            'cost_usd'      => $result['cost_usd'],
            'duration_ms'   => $result['duration_ms'],
            'metadata'      => (($result['attempt_errors'] ? ['attempt_errors' => $result['attempt_errors']] : []) + $meta) ?: null,
            'status'        => 'completed',
        ]);

        $this->subscriptionService->useQuota($customerId, 'ai_chat');

        if ($templateId) {
            AiPromptTemplate::whereKey($templateId)->increment('usage_count');
        }

        return response()->json([
            'session_id' => $result['session_id'],
            'response'   => $result['response'],
            'events'     => [],
            'model_used' => $result['model_used'],
        ]);
    }

    /**
     * Record and report a failed chat call (T-004). Quota is not consumed.
     */
    private function chatFailed(int $customerId, string $message, string $error, string $model = 'ohha-core', ?string $sessionId = null, array $meta = []): JsonResponse
    {
        $error = AiErrorReporter::sanitize($error);
        AiErrorReporter::report('ai_chat', $error, ['customer' => $customerId]);

        AiToolHistory::create([
            'customer_id'   => $customerId,
            'tool_type'     => 'chat',
            'session_id'    => $sessionId,
            'model_used'    => mb_substr($model, 0, 120),
            'metadata'      => $meta ?: null,
            'prompt'        => $message,
            'status'        => 'failed',
            'error_message' => $error,
        ]);

        return response()->json([
            'error'   => 'ai_service_unavailable',
            'message'    => 'Dịch vụ AI đang tạm gián đoạn. Lượt dùng của bạn không bị trừ, vui lòng thử lại sau.',
            'session_id' => $sessionId,
        ], 502);
    }

    /**
     * POST /api/v1/ai-chat/stream
     * SSE streaming response — proxies OHHA Core streaming endpoint.
     */
    public function stream(Request $request): StreamedResponse
    {
        $request->validate([
            'message'    => 'required|string|min:1|max:5000',
            'session_id' => 'nullable|string|max:36',
            'persona'    => 'nullable|string|in:default,game,secretary,advisor',
        ]);

        $customer = $request->user();
        $this->subscriptionService->ensurePlan($customer->id);
        $quota = $this->subscriptionService->checkQuota($customer->id, 'ai_chat');

        if (!$quota['allowed']) {
            return new StreamedResponse(function () {
                echo "data: " . json_encode(['error' => 'quota_exceeded', 'message' => 'Hết lượt chat AI tháng này.']) . "\n\n";
            }, 200, ['Content-Type' => 'text/event-stream', 'Cache-Control' => 'no-cache']);
        }

        $ohhaUrl = config('ai-tools.ii_agent.url');
        $message = $request->input('message');
        $sessionId = $request->input('session_id');
        $persona = $request->input('persona', 'game');

        return new StreamedResponse(function () use ($ohhaUrl, $message, $sessionId, $persona, $customer) {
            $ch = curl_init("{$ohhaUrl}/api/chat");
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'X-API-Key: ' . config('ai-tools.ohha_api_key', ''),
                    'Accept: text/event-stream',
                ],
                CURLOPT_POSTFIELDS => json_encode([
                    'message'    => $message,
                    'session_id' => $sessionId,
                    'persona'    => $persona,
                    'stream'     => true,
                ]),
                CURLOPT_WRITEFUNCTION => function ($ch, $data) {
                    echo $data;
                    if (ob_get_level()) ob_flush();
                    flush();
                    return strlen($data);
                },
                CURLOPT_TIMEOUT => 120,
            ]);

            curl_exec($ch);
            curl_close($ch);

            // Consume quota after successful stream
            $this->subscriptionService->useQuota($customer->id, 'ai_chat');
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    }

    /**
     * GET /api/v1/ai-chat/sessions
     * List user's chat sessions.
     */
    public function sessions(Request $request): JsonResponse
    {
        // T-017: one row per conversation (was grouped by customer, i.e. a single row).
        $sessions = AiToolHistory::forCustomer($request->user()->id)
            ->where('tool_type', 'chat')
            ->whereNotNull('session_id')
            ->selectRaw('session_id, MIN(id) as first_id, COUNT(*) as message_count, MIN(created_at) as started_at, MAX(created_at) as last_message_at')
            ->groupBy('session_id')
            ->orderByDesc('last_message_at')
            ->paginate(20);

        $titles = AiToolHistory::whereIn('id', $sessions->pluck('first_id'))->pluck('prompt', 'id');

        $sessions->getCollection()->transform(fn ($row) => [
            'session_id'      => $row->session_id,
            'title'           => \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', (string) ($titles[$row->first_id] ?? ''))), 60),
            'message_count'   => (int) $row->message_count,
            'started_at'      => \Illuminate\Support\Carbon::parse($row->started_at)->toIso8601String(),
            'last_message_at' => \Illuminate\Support\Carbon::parse($row->last_message_at)->toIso8601String(),
        ]);

        return response()->json($sessions);
    }

    /**
     * GET /api/v1/ai-chat/sessions/{sessionId}
     * Messages of one of the customer's conversations (T-017).
     */
    public function sessionShow(Request $request, string $sessionId): JsonResponse
    {
        $rows = AiToolHistory::forCustomer($request->user()->id)
            ->where('tool_type', 'chat')
            ->where('session_id', $sessionId)
            ->orderBy('id')
            ->get(['id', 'prompt', 'response', 'status', 'metadata', 'created_at']);

        if ($rows->isEmpty()) {
            return response()->json(['error' => 'not_found', 'message' => 'Không tìm thấy cuộc trò chuyện.'], 404);
        }

        return response()->json([
            'session_id' => $sessionId,
            'context'    => $rows->reverse()->first(fn ($r) => ! empty($r->metadata['context']))?->metadata['context'],
            'messages'   => $rows->map(fn ($r) => [
                'id'         => $r->id,
                'prompt'     => $r->prompt,
                'response'   => $r->status === 'completed' ? $r->response : null,
                'status'     => $r->status,
                'created_at' => $r->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    /**
     * DELETE /api/v1/ai-chat/sessions/{sessionId}
     */
    public function sessionDestroy(Request $request, string $sessionId): JsonResponse
    {
        $customerId = $request->user()->id;
        $deleted = AiToolHistory::forCustomer($customerId)
            ->where('tool_type', 'chat')
            ->where('session_id', $sessionId)
            ->delete();

        Cache::forget('ai_chat:'.$customerId.':'.$sessionId);

        if ($deleted === 0) {
            return response()->json(['error' => 'not_found', 'message' => 'Không tìm thấy cuộc trò chuyện.'], 404);
        }

        return response()->json(['success' => true, 'deleted' => $deleted]);
    }

    /**
     * GET /api/v1/ai-chat/prompts?engine=&category=&q=
     * Prompt library in the current locale (T-018).
     */
    public function prompts(Request $request): JsonResponse
    {
        $request->validate([
            'engine'   => 'nullable|string|max:40',
            'category' => 'nullable|string|max:60',
            'q'        => 'nullable|string|max:100',
        ]);

        $library = $this->promptLibrary->library();
        $engine = $request->input('engine');
        $category = $request->input('category');
        $q = mb_strtolower(trim((string) $request->input('q', '')));

        $prompts = array_values(array_filter($library['prompts'], function ($p) use ($engine, $category, $q) {
            if ($engine && $p['engines'] && ! in_array($engine, $p['engines'], true)) {
                return false;
            }
            if ($category && $p['category'] !== $category) {
                return false;
            }

            return $q === '' || str_contains(mb_strtolower($p['title'].' '.$p['description'].' '.$p['body']), $q);
        }));

        return response()->json(['categories' => $library['categories'], 'prompts' => $prompts]);
    }

    /**
     * GET /api/v1/ai-chat/engines
     */
    public function engines(): JsonResponse
    {
        return response()->json([
            'engines' => collect($this->contextService->engines())
                ->map(fn ($e, $slug) => ['slug' => $slug, 'name' => $e['name'], 'language' => $e['language']])
                ->values(),
        ]);
    }

    /**
     * GET /api/v1/ai-chat/assets
     * The customer's own assets that can be attached as context (descriptions only, T-017).
     */
    public function assets(Request $request): JsonResponse
    {
        return response()->json([
            'engines' => collect($this->contextService->engines())
                ->map(fn ($e, $slug) => ['slug' => $slug, 'name' => $e['name'], 'language' => $e['language']])->values(),
            'note'    => 'AI chỉ đọc mô tả, không đọc code hay file.',
        ] + $this->contextService->assetsFor($request->user()->id));
    }

    /**
     * GET /api/v1/ai-chat/config
     * Return WebSocket connection info for client.
     */
    public function config(Request $request): JsonResponse
    {
        $customer = $request->user();
        $this->subscriptionService->ensurePlan($customer->id);
        $quota = $this->subscriptionService->checkQuota($customer->id, 'ai_chat');

        return response()->json([
            'message_url' => route('api.ai-chat.message'),
            'stream_url'  => route('api.ai-chat.stream'),
            'persona'     => 'game',
            'quota'       => $quota,
        ]);
    }
}
