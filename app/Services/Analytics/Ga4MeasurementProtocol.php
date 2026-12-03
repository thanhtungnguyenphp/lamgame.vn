<?php

namespace App\Services\Analytics;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * T-005: server-side GA4 events for money events (purchase, subscribe_success), so ad blockers do not hide them.
 *
 * Respects the cookie banner: only sends when the visitor has a _ga cookie, which GA4 sets only after the
 * visitor accepted analytics (partials/analytics.blade.php). Needs GA4_API_SECRET (GA4 > Admin > Data streams >
 * Measurement Protocol API secrets); without it nothing is sent. Each event is sent at most once (dedup key).
 * GA4 also de-duplicates "purchase" by transaction_id with the client-side event on the success page.
 */
class Ga4MeasurementProtocol
{
    public function enabled(): bool
    {
        return (bool) config('google_analytics.enabled')
            && config('google_analytics.tracking_id')
            && config('google_analytics.api_secret');
    }

    /**
     * Client id from the _ga cookie ("GA1.1.123456789.1700000000" -> "123456789.1700000000").
     */
    public function clientId(?Request $request): ?string
    {
        $cookie = (string) ($request?->cookie('_ga') ?? ($_COOKIE['_ga'] ?? ''));
        if (preg_match('/^GA\d\.\d+\.(\d+\.\d+)$/', $cookie, $m)) {
            return $m[1];
        }

        return null;
    }

    public function send(string $dedupKey, string $event, array $params, ?Request $request = null): bool
    {
        try {
            if (! $this->enabled()) {
                return false;
            }
            $clientId = $this->clientId($request ?? request());
            if ($clientId === null || ! Cache::add('ga4mp:'.$dedupKey, 1, now()->addDays(60))) {
                return false;
            }

            $response = Http::timeout(5)->post('https://www.google-analytics.com/mp/collect?'.http_build_query([
                'measurement_id' => config('google_analytics.tracking_id'),
                'api_secret'     => config('google_analytics.api_secret'),
            ]), [
                'client_id' => $clientId,
                'events'    => [['name' => $event, 'params' => $params + ['engagement_time_msec' => 1]]],
            ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('ga4 measurement protocol failed: '.$e->getMessage(), ['event' => $event]);

            return false;
        }
    }
}
