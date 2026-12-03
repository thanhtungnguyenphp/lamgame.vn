<?php

namespace App\Console\Commands;

use App\Services\AI\AiErrorReporter;
use App\Services\AiToolsProxyService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * T-004: synthetic check for the AI features, scheduled every 15 minutes.
 *
 * - tools: one tiny request to the primary model used by /api/v1/ai-tools/* (Gemini).
 * - chat:  one tiny request to lg-ohha-ai /api/chat, used by the AI Tools dashboard chat.
 *
 * Alerts (log + Sentry) are sent only when a check changes state, so an outage produces one
 * "down" alert and one "recovered" log line instead of an alert every 15 minutes.
 * Cost per run is a few tokens.
 */
class AiHealthCheck extends Command
{
    protected $signature = 'ai:health-check
                            {--only= : tools or chat}
                            {--deep : with OpenRouter, also send one tiny completion to the first model of the free chain}';

    protected $description = 'Check that the AI providers answer, alert on state changes';

    public function handle(AiToolsProxyService $tools): int
    {
        $results = [];

        $direct = config('ai-tools.chat.driver') === 'direct';

        if ($this->option('only') !== 'chat') {
            // OpenRouter: check key and credit without spending tokens (a completion every 15 min would use
            // up the daily quota of free models). --deep adds a real completion.
            $results['tools'] = $tools->openRouterEnabled() ? $tools->probeOpenRouterKey() : $tools->probe();

            if ($this->option('deep') && $tools->openRouterEnabled()) {
                $results['model'] = $tools->probe();
            }
        }

        // With AI_CHAT_DRIVER=direct the chat uses the same provider as the tools.
        if ($this->option('only') !== 'tools' && ! $direct) {
            $results['chat'] = $this->probeChat();
        }

        $allOk = true;
        foreach ($results as $name => $r) {
            $allOk = $allOk && $r['ok'];
            $extra = isset($r['limit_remaining']) ? ' (còn $'.$r['limit_remaining'].')' : '';
            $this->line(sprintf('%-5s %s  %s  %d ms  %s%s', $name, $r['ok'] ? 'OK  ' : 'FAIL', $r['model'], $r['ms'], $r['error'] ?? '', $extra));
            $this->track($name, $r);
        }

        Cache::put('ai_health:last', ['at' => now()->toIso8601String(), 'results' => $results], now()->addDay());

        return $allOk ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return array{ok: bool, model: string, ms: int, error: ?string}
     */
    private function probeChat(): array
    {
        $start = microtime(true);

        try {
            $response = Http::timeout(60)
                ->withHeaders(['X-API-Key' => (string) config('ai-tools.ohha_api_key', '')])
                ->post(rtrim((string) config('ai-tools.ii_agent.url'), '/').'/api/chat', [
                    'message' => 'ping. Reply with one word.',
                    'session_id' => 'lamgame-health-check',
                    'persona' => 'default',
                ]);

            $ok = $response->successful();
            $error = $ok ? null : AiErrorReporter::describeResponse($response);
        } catch (\Throwable $e) {
            $ok = false;
            $error = AiErrorReporter::sanitize($e->getMessage(), 300);
        }

        return ['ok' => $ok, 'model' => 'ohha-core', 'ms' => (int) ((microtime(true) - $start) * 1000), 'error' => $error];
    }

    private function track(string $name, array $result): void
    {
        $key = 'ai_health:state:'.$name;
        $previous = Cache::get($key);
        $state = $result['ok'] ? 'up' : 'down';
        Cache::forever($key, $state);

        if ($state === $previous) {
            return;
        }

        if ($state === 'down') {
            AiErrorReporter::report('health_'.$name, (string) $result['error'], ['model' => $result['model']]);
        } elseif ($previous === 'down') {
            Log::info('AI recovered', ['check' => $name, 'model' => $result['model'], 'ms' => $result['ms']]);
        }
    }
}
