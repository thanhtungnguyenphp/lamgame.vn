<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiToolHistory;
use App\Services\AI\AiErrorReporter;
use App\Services\AiToolsProxyService;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiChatController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptionService,
        private AiToolsProxyService $proxyService,
    ) {}

    /**
     * POST /api/v1/ai-chat/message
     * Proxy chat message to OHHA Core server with auth + quota check.
     */
    public function message(Request $request): JsonResponse
    {
        $request->validate([
            'message'    => 'required|string|min:1|max:5000',
            'session_id' => 'nullable|string|max:36',
            'persona'    => 'nullable|string|in:default,game,secretary,advisor',
        ]);

        $customer = $request->user();
        $this->subscriptionService->ensurePlan($customer->id);
        $quota = $this->subscriptionService->checkQuota($customer->id, 'ai_concept');

        if (!$quota['allowed']) {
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
                'model_used'  => 'ohha-core',
                'prompt'      => $request->input('message'),
                'response'    => $data['response'] ?? '',
                'status'      => 'completed',
            ]);

            // Consume quota
            $this->subscriptionService->useQuota($customer->id, 'ai_concept');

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

        try {
            $result = $this->proxyService->chat($customerId, $message, $request->input('session_id'), (string) $request->input('persona', 'game'));
        } catch (\Throwable $e) {
            $error = 'direct: '.$e->getMessage();
            $model = implode(',', array_slice($this->proxyService->resolveChain($customerId, 'chat'), 0, 3));

            return $this->chatFailed($customerId, $message, $error, $model);
        }

        AiToolHistory::create([
            'customer_id'   => $customerId,
            'tool_type'     => 'chat',
            'model_used'    => $result['model_used'],
            'prompt'        => $message,
            'response'      => $result['response'],
            'tokens_input'  => $result['tokens_input'],
            'tokens_output' => $result['tokens_output'],
            'cost_usd'      => $result['cost_usd'],
            'duration_ms'   => $result['duration_ms'],
            'metadata'      => $result['attempt_errors'] ? ['attempt_errors' => $result['attempt_errors']] : null,
            'status'        => 'completed',
        ]);

        $this->subscriptionService->useQuota($customerId, 'ai_concept');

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
    private function chatFailed(int $customerId, string $message, string $error, string $model = 'ohha-core'): JsonResponse
    {
        $error = AiErrorReporter::sanitize($error);
        AiErrorReporter::report('ai_chat', $error, ['customer' => $customerId]);

        AiToolHistory::create([
            'customer_id'   => $customerId,
            'tool_type'     => 'chat',
            'model_used'    => mb_substr($model, 0, 120),
            'prompt'        => $message,
            'status'        => 'failed',
            'error_message' => $error,
        ]);

        return response()->json([
            'error'   => 'ai_service_unavailable',
            'message' => 'Dịch vụ AI đang tạm gián đoạn. Lượt dùng của bạn không bị trừ, vui lòng thử lại sau.',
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
        $quota = $this->subscriptionService->checkQuota($customer->id, 'ai_concept');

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
            $this->subscriptionService->useQuota($customer->id, 'ai_concept');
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
        $sessions = AiToolHistory::forCustomer($request->user()->id)
            ->where('tool_type', 'chat')
            ->selectRaw('MAX(id) as id, MIN(created_at) as started_at, COUNT(*) as message_count, MAX(created_at) as last_message_at')
            ->groupBy('customer_id')
            ->latest('last_message_at')
            ->paginate(20);

        return response()->json($sessions);
    }

    /**
     * GET /api/v1/ai-chat/config
     * Return WebSocket connection info for client.
     */
    public function config(Request $request): JsonResponse
    {
        $customer = $request->user();
        $this->subscriptionService->ensurePlan($customer->id);
        $quota = $this->subscriptionService->checkQuota($customer->id, 'ai_concept');

        return response()->json([
            'message_url' => route('api.ai-chat.message'),
            'stream_url'  => route('api.ai-chat.stream'),
            'persona'     => 'game',
            'quota'       => $quota,
        ]);
    }
}
