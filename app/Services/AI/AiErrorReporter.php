<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * T-004: one place to record AI provider failures.
 *
 * AI failures used to be invisible: the chat endpoint did not log or record anything, the tools
 * endpoint stored only "All configured AI providers failed", and nothing reached Sentry
 * (LOG_STACK=daily). Gemini ran out of prepaid credits and nobody noticed for months.
 */
class AiErrorReporter
{
    /** Minimum seconds between two Sentry events for the same source. */
    private const SENTRY_THROTTLE_SECONDS = 600;

    /**
     * Remove secrets from provider messages (Gemini puts the API key in the URL query string).
     */
    public static function sanitize(string $message, int $limit = 1000): string
    {
        $message = preg_replace('/([?&](?:key|api_key|apikey|token)=)[^&\s"\']+/i', '$1***', $message);
        $message = preg_replace('/\b(sk-[A-Za-z0-9_\-]{6})[A-Za-z0-9_\-]+/', '$1***', $message);
        $message = preg_replace('/\b(AIza[0-9A-Za-z_\-]{4})[0-9A-Za-z_\-]+/', '$1***', $message);
        $message = preg_replace('/\s+/', ' ', trim($message));

        return mb_substr($message, 0, $limit);
    }

    /**
     * Short "HTTP 402 Your prepayment credits are depleted..." summary of a failed HTTP response.
     */
    public static function describeResponse($response): string
    {
        $json = $response->json();
        $detail = is_array($json)
            ? (data_get($json, 'error.message') ?? data_get($json, 'message') ?? data_get($json, 'detail') ?? json_encode($json))
            : (string) $response->body();

        return self::sanitize('HTTP '.$response->status().' '.(is_string($detail) ? $detail : json_encode($detail)), 300);
    }

    /**
     * Log the failure and send it to Sentry, at most once per source every 10 minutes.
     */
    public static function report(string $source, string $message, array $context = []): void
    {
        $message = self::sanitize($message);
        Log::error('AI failure', ['source' => $source, 'error' => $message] + $context);

        if (! Cache::add('ai_failure_sentry:'.$source, 1, self::SENTRY_THROTTLE_SECONDS)) {
            return;
        }

        if (function_exists('Sentry\\withScope') && function_exists('Sentry\\captureMessage')) {
            \Sentry\withScope(function (\Sentry\State\Scope $scope) use ($source, $message, $context): void {
                $scope->setTag('ai_source', $source);
                $scope->setContext('ai_failure', $context);
                \Sentry\captureMessage("AI failure [{$source}]: {$message}", \Sentry\Severity::error());
            });
        }
    }
}
