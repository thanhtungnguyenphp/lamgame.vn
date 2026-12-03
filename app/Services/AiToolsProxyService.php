<?php

namespace App\Services;

use App\Models\AiToolHistory;
use App\Services\AI\AiErrorReporter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiToolsProxyService
{
    private SubscriptionService $subscriptionService;

    /** Cost reported by the provider for the last successful call (OpenRouter `usage.cost`), or null. */
    private ?float $lastCostUsd = null;

    /** Errors of the models that failed before the one that answered (stored in history metadata, T-015). */
    private array $lastAttemptErrors = [];

    private const CODE_TASKS = ['codegen', 'debug', 'review', 'test'];

    public function __construct(SubscriptionService $subscriptionService)
    {
        $this->subscriptionService = $subscriptionService;
    }

    /**
     * Execute AI tool request: check quota → call II-Agent → save history → use quota.
     */
    public function execute(int $customerId, string $toolType, string $prompt, array $options = []): array
    {
        $quotaFeature = config("ai-tools.quota_map.{$toolType}");
        if (!$quotaFeature) {
            return ['error' => 'invalid_tool', 'message' => 'Tool type không hợp lệ'];
        }

        // Check quota (activates the Free plan for customers that have none yet, T-014)
        $this->subscriptionService->ensurePlan($customerId);
        $quota = $this->subscriptionService->checkQuota($customerId, $quotaFeature);
        if (!$quota['allowed']) {
            return [
                'error'   => $quota['limit'] === 0 ? 'feature_not_available' : 'quota_exceeded',
                'message' => $quota['limit'] === 0
                    ? 'Tính năng này không có trong gói của bạn'
                    : "Bạn đã hết lượt {$quotaFeature} tháng này",
                'quota'   => $quota,
                'upsell'  => $this->getUpsell($quota['plan'], $toolType),
            ];
        }

        // Resolve model & build prompt
        $model = $this->resolveModel($customerId, $toolType);
        $systemPrompt = $this->buildSystemPrompt($toolType, $options);
        $maxTokens = config("ai-tools.max_tokens.{$toolType}", 4096);

        // Create history record
        $history = AiToolHistory::create([
            'customer_id' => $customerId,
            'tool_type'   => $toolType,
            'model_used'  => $model,
            'prompt'      => $prompt,
            'metadata'    => $options ?: null,
            'status'      => 'pending',
        ]);

        // Call LLM — supports OpenAI, DeepSeek, Gemini, Anthropic
        $startTime = microtime(true);
        try {
            [$text, $tokensIn, $tokensOut, $durationMs, $usedModel] = $this->callLLMWithFallback(
                $this->resolveChain($customerId, $toolType),
                $systemPrompt,
                $prompt,
                $maxTokens,
                $startTime,
            );

            $history->update([
                'status'        => 'completed',
                'model_used'    => $usedModel,
                'response'      => $text,
                'tokens_input'  => $tokensIn,
                'tokens_output' => $tokensOut,
                'cost_usd'      => $this->estimateCost($usedModel, $tokensIn, $tokensOut),
                'duration_ms'   => $durationMs,
                'metadata'      => $this->withAttemptErrors($options ?: []),
            ]);

            // Use quota after success
            $this->subscriptionService->useQuota($customerId, $quotaFeature);
            $quotaAfter = $this->subscriptionService->checkQuota($customerId, $quotaFeature);

            return [
                'id'              => $history->id,
                'tool_type'       => $toolType,
                'status'          => 'completed',
                'response'        => $text,
                'model_used'      => $usedModel,
                'tokens_input'    => $tokensIn,
                'tokens_output'   => $tokensOut,
                'duration_ms'     => $durationMs,
                'quota_remaining' => max(0, ($quotaAfter['limit'] === -1 ? PHP_INT_MAX : $quotaAfter['limit']) - $quotaAfter['used']),
            ];
        } catch (\Exception $e) {
            $durationMs = (int) ((microtime(true) - $startTime) * 1000);
            $error = AiErrorReporter::sanitize($e->getMessage());
            AiErrorReporter::report('ai_tools', $error, ['tool' => $toolType, 'customer' => $customerId, 'model' => $model]);
            $history->update(['status' => 'failed', 'error_message' => $error, 'duration_ms' => $durationMs]);

            // Quota is only consumed on success (above), so the user does not lose a credit.
            return ['error' => 'ai_service_unavailable', 'message' => 'Dịch vụ AI đang tạm gián đoạn. Lượt dùng của bạn không bị trừ, vui lòng thử lại sau.'];
        }
    }

    /**
     * Model shown as "intended" for a request: the first model of the chain.
     */
    public function resolveModel(int $customerId, string $toolType): string
    {
        return $this->resolveChain($customerId, $toolType)[0];
    }

    /**
     * Ordered list of models to try for this customer and tool (T-014).
     *
     * With OPENROUTER_API_KEY: config('ai-tools.openrouter.chains')[plan][default|code].
     * Without it: the legacy single model per plan (config('ai-tools.models')) plus fallback_models.
     *
     * @return list<string>
     */
    public function resolveChain(int $customerId, string $toolType): array
    {
        $slug = $this->planSlug($customerId);
        $kind = in_array($toolType, self::CODE_TASKS, true) ? 'code' : 'default';

        if ($this->openRouterEnabled()) {
            $chains = config('ai-tools.openrouter.chains', []);
            $alias = config('ai-tools.openrouter.chain_aliases', [])[$slug] ?? config('ai-tools.plan_aliases', [])[$slug] ?? null;
            $plan = $chains[$slug] ?? ($alias ? ($chains[$alias] ?? null) : null) ?? $chains['free'] ?? [];
            $chain = $plan[$kind] ?? $plan['default'] ?? [];

            if ($chain !== []) {
                return array_values(array_unique($chain));
            }
        }

        $models = config('ai-tools.models', []);
        $aliases = config('ai-tools.plan_aliases', []);
        $modelConfig = $models[$slug] ?? $models[$aliases[$slug] ?? ''] ?? null;

        if ($modelConfig === null) {
            Log::warning('Unknown AI subscription plan; using free model', ['plan' => $slug]);
            $modelConfig = $models['free'] ?? 'gemini-2.5-flash';
        }

        $primary = is_array($modelConfig)
            ? ($kind === 'code' ? ($modelConfig['code'] ?? $modelConfig['default']) : $modelConfig['default'])
            : $modelConfig;

        return array_values(array_unique(array_filter([$primary, ...config('ai-tools.fallback_models', [])])));
    }

    public function openRouterEnabled(): bool
    {
        return filled(config('ai-tools.openrouter.key'));
    }

    private function planSlug(int $customerId): string
    {
        return $this->subscriptionService->getUserPlan($customerId)?->slug ?? 'free';
    }

    public function buildSystemPrompt(string $toolType, array $options = []): string
    {
        $engine = $options['engine'] ?? 'any';
        $language = $options['language'] ?? 'any';

        return match ($toolType) {
            'concept' => 'You are an expert game designer. Given a game idea, create a structured Game Design Document mini with: 1) Game title suggestions (3-5), 2) Gameplay description (200-500 words), 3) Core mechanics, 4) Target platform, 5) Tech stack suggestion, 6) Monetization strategy, 7) Development timeline. Focus on practical designs for indie developers. Output in the user\'s language.',
            'codegen' => "You are an expert {$engine} game developer using {$language}. Generate clean, production-ready code. Include: complete copy-paste ready code, inline comments, {$engine} best practices, integration instructions, and required dependencies.",
            'debug'   => 'You are an expert game developer and debugger. Analyze the code and error. Provide: 1) Root cause analysis, 2) Fixed code (changed parts only), 3) Why the bug occurred, 4) Prevention tips. Be concise.',
            'test'    => "You are an expert in testing {$engine} games using {$language}. Generate a comprehensive test suite: happy path, edge cases, error cases, mocks/stubs. Each test should have a descriptive name.",
            'review'  => 'You are a senior game developer performing code review. Output: Score (1-10), Issues by severity (CRITICAL/WARNING/INFO) with line numbers and fixes, Performance concerns, Best practices violations, Refactored code if needed.',
            'asset'   => 'You are generating a game asset based on the user\'s description.',
            'generate_image' => 'You are a game asset artist. Generate a detailed description for creating: ' . ($options['style'] ?? 'pixel-art') . ' style game asset (' . ($options['type'] ?? 'sprite') . '). Size: ' . ($options['size'] ?? '64x64') . '. Be very specific about colors, shapes, animation frames if applicable. Output a clear prompt suitable for image generation.',
            'gdd_generator' => 'You are an expert game designer creating a full Game Design Document. Genre: ' . ($options['genre'] ?? 'any') . '. Platform: ' . ($options['platform'] ?? 'mobile') . '. Monetization: ' . ($options['monetization'] ?? 'f2p') . '. Create a comprehensive GDD with sections: 1) Executive Summary, 2) Gameplay Mechanics, 3) Game World & Story, 4) Art & Audio Direction, 5) UI/UX Flow, 6) Monetization Design, 7) Technical Requirements, 8) Development Milestones, 9) KPIs & Success Metrics. Output in the user\'s language.',
            default   => 'You are a helpful AI assistant for game developers.',
        };
    }

    private function getUpsell(?string $currentPlan, string $toolType): array
    {
        $target = match ($currentPlan) {
            null, 'free' => 'basic',
            'basic'      => 'pro',
            'pro'        => 'studio',
            'business'   => 'studio',
            'studio'     => 'enterprise',
            default      => 'pro',
        };
        return ['plan' => $target, 'url' => '/ai-tools'];
    }

    /**
     * Retry the primary model and then fail over to configured providers.
     * Prompt content is never written to retry logs.
     */
    private function callLLMWithFallback(
        array $models,
        string $systemPrompt,
        string|array $prompt,
        int $maxTokens,
        float $startTime,
    ): array {
        $models = array_values(array_unique(array_filter($models)));
        $attempts = max(1, (int) config('ai-tools.ii_agent.attempts', 2));
        $delayMs = max(0, (int) config('ai-tools.ii_agent.retry_delay_ms', 300));
        $lastException = null;
        $errors = [];
        $this->lastAttemptErrors = [];

        foreach ($models as $model) {
            // Do not spend retries (and response time) on a provider that has no API key.
            if (! $this->providerConfigured($model)) {
                $errors[] = "{$model}: bỏ qua, chưa cấu hình API key";
                continue;
            }

            // OpenRouter chains move on to the next model at once (free models fail with 429 when their
            // daily quota is used up; retrying the same model only adds latency).
            $tries = $this->isOpenRouterModel($model) ? 1 : $attempts;

            for ($attempt = 1; $attempt <= $tries; $attempt++) {
                try {
                    $result = $this->callLLM($model, $systemPrompt, $prompt, $maxTokens, $startTime);
                    $this->lastAttemptErrors = array_values($errors);

                    return [...$result, $model];
                } catch (\Throwable $exception) {
                    $lastException = $exception;
                    $errors[$model] = $model.': '.AiErrorReporter::sanitize($exception->getMessage(), 300);
                    Log::warning('AI provider attempt failed', [
                        'model' => $model,
                        'attempt' => $attempt,
                        'status' => $exception->getCode(),
                    ]);
                    if ($attempt < $tries && $delayMs > 0) {
                        usleep($delayMs * 1000);
                    }
                }
            }
        }

        // Keep the real provider errors (e.g. "HTTP 402 prepayment credits are depleted") instead of a generic message.
        throw new \RuntimeException('All configured AI providers failed. '.implode(' | ', $errors), 0, $lastException);
    }

    /**
     * Whether the API key for the provider of $model is configured.
     */
    public function providerConfigured(string $model): bool
    {
        if ($this->isOpenRouterModel($model)) {
            return $this->openRouterEnabled();
        }

        $key = match (true) {
            str_starts_with($model, 'deepseek') => 'deepseek_key',
            str_starts_with($model, 'gemini') => 'gemini_key',
            str_starts_with($model, 'claude') => 'anthropic_key',
            default => 'openai_key',
        };

        return filled(config('ai-tools.'.$key));
    }

    /**
     * Minimal call to the primary model, used by `php artisan ai:health-check`.
     *
     * @return array{ok: bool, model: string, ms: int, error: ?string}
     */
    public function probe(?string $model = null): array
    {
        $model ??= $this->openRouterEnabled()
            ? (string) (config('ai-tools.openrouter.chains.free.default')[0] ?? 'qwen/qwen3.7-flash')
            : (string) (config('ai-tools.models.free') ?: 'gemini-2.5-flash');
        $start = microtime(true);

        if (! $this->providerConfigured($model)) {
            return ['ok' => false, 'model' => $model, 'ms' => 0, 'error' => 'chưa cấu hình API key'];
        }

        try {
            // 256 tokens: reasoning models spend part of the budget on thinking; 16 tokens gave empty answers.
            $this->callLLM($model, 'Reply with one word.', 'ping', 256, $start);

            return ['ok' => true, 'model' => $model, 'ms' => (int) ((microtime(true) - $start) * 1000), 'error' => null];
        } catch (\Throwable $e) {
            return ['ok' => false, 'model' => $model, 'ms' => (int) ((microtime(true) - $start) * 1000), 'error' => AiErrorReporter::sanitize($e->getMessage(), 300)];
        }
    }

    /**
     * Call LLM API — auto-detect provider from model name.
     * Returns [text, tokensIn, tokensOut, durationMs]
     */
    private function callLLM(string $model, string $systemPrompt, string|array $prompt, int $maxTokens, float $startTime): array
    {
        $this->lastCostUsd = null;

        // OpenRouter ("vendor/model"). Checked first: ids such as "deepseek/deepseek-v3.2" must not be
        // routed to the direct DeepSeek API below.
        if ($this->isOpenRouterModel($model)) {
            return $this->callOpenRouter($model, $systemPrompt, $prompt, $maxTokens, $startTime);
        }

        // The direct providers below take a single user prompt; flatten a chat history if given.
        if (is_array($prompt)) {
            $prompt = collect($prompt)->map(fn ($m) => strtoupper($m['role']).': '.$m['content'])->implode("\n\n");
        }

        $timeout = config('ai-tools.ii_agent.timeout');

        // DeepSeek (OpenAI-compatible API)
        if (str_starts_with($model, 'deepseek')) {
            $response = Http::timeout($timeout)
                ->withToken(config('ai-tools.deepseek_key'))
                ->post('https://api.deepseek.com/chat/completions', [
                    'model'      => $model,
                    'max_tokens' => $maxTokens,
                    'messages'   => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);
            $this->throwIfFailed($response);
            $data = $response->json();
            return [
                $data['choices'][0]['message']['content'] ?? '',
                $data['usage']['prompt_tokens'] ?? 0,
                $data['usage']['completion_tokens'] ?? 0,
                (int) ((microtime(true) - $startTime) * 1000),
            ];
        }

        // Gemini
        if (str_starts_with($model, 'gemini')) {
            $geminiModel = $model ?: 'gemini-2.0-flash';
            $response = Http::timeout($timeout)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$geminiModel}:generateContent?key=" . config('ai-tools.gemini_key'), [
                    'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                    'contents'          => [['parts' => [['text' => $prompt]]]],
                    'generationConfig'  => ['maxOutputTokens' => $maxTokens],
                ]);
            $this->throwIfFailed($response);
            $data = $response->json();
            return [
                $data['candidates'][0]['content']['parts'][0]['text'] ?? '',
                $data['usageMetadata']['promptTokenCount'] ?? 0,
                $data['usageMetadata']['candidatesTokenCount'] ?? 0,
                (int) ((microtime(true) - $startTime) * 1000),
            ];
        }

        // Claude / Anthropic
        if (str_starts_with($model, 'claude')) {
            $response = Http::timeout($timeout)
                ->withHeaders(['x-api-key' => config('ai-tools.anthropic_key'), 'anthropic-version' => '2023-06-01'])
                ->post('https://api.anthropic.com/v1/messages', [
                    'model'      => $model,
                    'max_tokens' => $maxTokens,
                    'system'     => $systemPrompt,
                    'messages'   => [['role' => 'user', 'content' => $prompt]],
                ]);
            $this->throwIfFailed($response);
            $data = $response->json();
            return [
                $data['content'][0]['text'] ?? '',
                $data['usage']['input_tokens'] ?? 0,
                $data['usage']['output_tokens'] ?? 0,
                (int) ((microtime(true) - $startTime) * 1000),
            ];
        }

        // OpenAI (default: gpt-4o-mini, gpt-4o, etc.)
        $response = Http::timeout($timeout)
            ->withToken(config('ai-tools.openai_key'))
            ->post('https://api.openai.com/v1/chat/completions', [
                'model'      => $model,
                'max_tokens' => $maxTokens,
                'messages'   => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);
        $this->throwIfFailed($response);
        $data = $response->json();
        return [
            $data['choices'][0]['message']['content'] ?? '',
            $data['usage']['prompt_tokens'] ?? 0,
            $data['usage']['completion_tokens'] ?? 0,
            (int) ((microtime(true) - $startTime) * 1000),
        ];
    }

    private function throwIfFailed($response): void
    {
        if (!$response->successful()) {
            throw new \RuntimeException('LLM API error: '.AiErrorReporter::describeResponse($response), $response->status());
        }
    }

    private function estimateCost(string $model, int $tokensIn, int $tokensOut): float
    {
        if ($this->lastCostUsd !== null) {
            return $this->lastCostUsd;
        }

        if (str_ends_with($model, ':free')) {
            return 0.0;
        }

        $rates = [
            'deepseek-chat'     => ['in' => 0.14, 'out' => 0.28],
            'gpt-4o-mini'       => ['in' => 0.15, 'out' => 0.60],
            'gpt-4o'            => ['in' => 2.50, 'out' => 10.00],
            'gemini-2.0-flash'  => ['in' => 0.10, 'out' => 0.40],
            'gemini-2.5-flash'  => ['in' => 0.30, 'out' => 2.50],
            'claude-sonnet-4-6' => ['in' => 3.00, 'out' => 15.00],
        ];
        $rate = $rates[$model] ?? $rates['deepseek-chat'];
        return ($tokensIn * $rate['in'] + $tokensOut * $rate['out']) / 1_000_000;
    }

    public function isOpenRouterModel(string $model): bool
    {
        return str_contains($model, '/');
    }

    /**
     * OpenRouter chat completion (OpenAI compatible). Returns [text, tokensIn, tokensOut, durationMs].
     * $prompt is a user prompt, or a list of ['role' => 'user'|'assistant', 'content' => ...] messages.
     */
    private function callOpenRouter(string $model, string $systemPrompt, string|array $prompt, int $maxTokens, float $startTime): array
    {
        $messages = [['role' => 'system', 'content' => $systemPrompt]];
        foreach (is_array($prompt) ? $prompt : [['role' => 'user', 'content' => $prompt]] as $m) {
            $messages[] = ['role' => $m['role'], 'content' => (string) $m['content']];
        }

        $body = [
            'model'      => $model,
            'messages'   => $messages,
            'max_tokens' => $maxTokens,
            'usage'      => ['include' => true],
        ];

        $effort = (string) config('ai-tools.openrouter.reasoning_effort', 'off');
        if ($effort === 'off') {
            $body['reasoning'] = ['enabled' => false];
        } elseif ($effort !== '') {
            $body['reasoning'] = ['effort' => $effort, 'exclude' => true];
        }

        $timeout = str_ends_with($model, ':free')
            ? (int) config('ai-tools.openrouter.free_timeout', 20)
            : (int) config('ai-tools.openrouter.timeout', 90);

        $response = Http::timeout($timeout)
            ->withToken((string) config('ai-tools.openrouter.key'))
            ->withHeaders([
                'HTTP-Referer' => (string) config('ai-tools.openrouter.referer'),
                'X-Title'      => (string) config('ai-tools.openrouter.title'),
            ])
            ->post(rtrim((string) config('ai-tools.openrouter.base_url'), '/').'/chat/completions', $body);

        $this->throwIfFailed($response);
        $data = $response->json();

        // OpenRouter can answer 200 with an error object (e.g. upstream provider failure).
        if (isset($data['error'])) {
            throw new \RuntimeException('LLM API error: '.AiErrorReporter::sanitize(json_encode($data['error'], JSON_UNESCAPED_UNICODE), 300));
        }

        $text = trim((string) ($data['choices'][0]['message']['content'] ?? ''));
        if ($text === '') {
            $finish = $data['choices'][0]['finish_reason'] ?? 'unknown';
            throw new \RuntimeException("LLM API error: empty answer (finish_reason={$finish})");
        }

        $cost = $data['usage']['cost'] ?? null;
        $this->lastCostUsd = is_numeric($cost) ? (float) $cost : null;

        return [
            $text,
            (int) ($data['usage']['prompt_tokens'] ?? 0),
            (int) ($data['usage']['completion_tokens'] ?? 0),
            (int) ((microtime(true) - $startTime) * 1000),
        ];
    }

    /**
     * Direct AI chat (AI_CHAT_DRIVER=direct, T-014): uses the customer's "default" model chain and keeps the
     * last messages of the session in cache so follow-up questions have context.
     *
     * @return array{session_id: string, response: string, model_used: string, tokens_input: int, tokens_output: int, cost_usd: float, duration_ms: int}
     */
    public function chat(int $customerId, string $message, ?string $sessionId, string $persona = 'game', string $context = ''): array
    {
        $sessionId = $sessionId ?: (string) \Illuminate\Support\Str::uuid();
        $cacheKey = 'ai_chat:'.$customerId.':'.$sessionId;
        $keep = max(2, (int) config('ai-tools.chat.history_messages', 10));

        // T-017: conversations can be reopened from history after the cache expired; rebuild from the DB.
        $history = Cache::get($cacheKey) ?? $this->chatHistoryFromDb($customerId, $sessionId, $keep);
        $messages = [...$history, ['role' => 'user', 'content' => $message]];

        $system = $this->chatSystemPrompt($persona);
        if ($context !== '') {
            $system .= "\n\n".$context;
        }

        $start = microtime(true);
        [$text, $tokensIn, $tokensOut, $durationMs, $usedModel] = $this->callLLMWithFallback(
            $this->resolveChain($customerId, 'chat'),
            $system,
            $messages,
            (int) config('ai-tools.chat.max_tokens', 2048),
            $start,
        );

        $messages[] = ['role' => 'assistant', 'content' => $text];
        Cache::put($cacheKey, array_slice($messages, -$keep), now()->addMinutes((int) config('ai-tools.chat.history_ttl_minutes', 120)));

        return [
            'session_id'    => $sessionId,
            'response'      => $text,
            'model_used'    => $usedModel,
            'tokens_input'  => $tokensIn,
            'tokens_output' => $tokensOut,
            'cost_usd'      => $this->estimateCost($usedModel, $tokensIn, $tokensOut),
            'duration_ms'   => $durationMs,
            'attempt_errors' => $this->lastAttemptErrors,
        ];
    }

    /**
     * Last completed turns of a conversation as chat messages (oldest first).
     *
     * @return list<array{role: string, content: string}>
     */
    private function chatHistoryFromDb(int $customerId, string $sessionId, int $keep): array
    {
        $rows = AiToolHistory::forCustomer($customerId)
            ->where('tool_type', 'chat')
            ->where('session_id', $sessionId)
            ->where('status', 'completed')
            ->latest('id')
            ->take(max(1, intdiv($keep, 2)))
            ->get(['prompt', 'response'])
            ->reverse();

        $messages = [];
        foreach ($rows as $row) {
            $messages[] = ['role' => 'user', 'content' => (string) $row->prompt];
            $messages[] = ['role' => 'assistant', 'content' => (string) $row->response];
        }

        return $messages;
    }

    /**
     * Add the failed attempts of the last call to a history metadata array.
     */
    public function withAttemptErrors(array $metadata): ?array
    {
        if ($this->lastAttemptErrors !== []) {
            $metadata['attempt_errors'] = $this->lastAttemptErrors;
        }

        return $metadata ?: null;
    }

    private function chatSystemPrompt(string $persona): string
    {
        return match ($persona) {
            'secretary' => 'You are a concise, organised assistant for an indie game studio. Help with planning, emails, schedules and summaries.',
            'advisor'   => 'You are a business advisor for indie game developers: monetisation, publishing, marketing, pricing and team planning. Give practical, specific advice.',
            'default'   => 'You are a helpful assistant.',
            default     => 'You are LamGame AI, an expert assistant for game developers (design, Unity, Godot, Phaser, C#, GDScript, JavaScript, art pipelines, publishing). Give practical answers with code when useful.',
        }.' Always answer in the language the user writes in (Vietnamese if the user writes Vietnamese). Use Markdown.';
    }

    /**
     * OpenRouter account check without spending tokens: GET /key (key validity, credit limit and usage).
     *
     * @return array{ok: bool, model: string, ms: int, error: ?string, limit_remaining: ?float}
     */
    public function probeOpenRouterKey(): array
    {
        $start = microtime(true);

        if (! $this->openRouterEnabled()) {
            return ['ok' => false, 'model' => 'openrouter', 'ms' => 0, 'error' => 'chưa cấu hình OPENROUTER_API_KEY', 'limit_remaining' => null];
        }

        try {
            $response = Http::timeout(15)->withToken((string) config('ai-tools.openrouter.key'))
                ->get(rtrim((string) config('ai-tools.openrouter.base_url'), '/').'/key');

            if (! $response->successful()) {
                return ['ok' => false, 'model' => 'openrouter', 'ms' => (int) ((microtime(true) - $start) * 1000), 'error' => AiErrorReporter::describeResponse($response), 'limit_remaining' => null];
            }

            $remaining = $response->json('data.limit_remaining');
            $ok = $remaining === null || (float) $remaining > 0;

            return [
                'ok' => $ok,
                'model' => 'openrouter',
                'ms' => (int) ((microtime(true) - $start) * 1000),
                'error' => $ok ? null : 'hết hạn mức (limit_remaining = '.$remaining.')',
                'limit_remaining' => $remaining === null ? null : (float) $remaining,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'model' => 'openrouter', 'ms' => (int) ((microtime(true) - $start) * 1000), 'error' => AiErrorReporter::sanitize($e->getMessage(), 300), 'limit_remaining' => null];
        }
    }
}
