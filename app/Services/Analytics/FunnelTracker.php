<?php

namespace App\Services\Analytics;

use App\Models\FunnelEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * T-005: records funnel steps server-side, so the numbers do not depend on cookie consent or ad blockers.
 *
 * - Bots and test tools are ignored (user agent check).
 * - The same visitor + step + item is counted once per 30 minutes (reloads do not inflate numbers).
 * - Stores no IP, user agent or cookie. The visitor key is a salted hash of the session id (or customer id).
 * - Never throws: tracking must not break a page or a checkout.
 */
class FunnelTracker
{
    /** Steps that can be recorded. */
    public const EVENTS = [
        'view_item', 'add_to_cart', 'begin_checkout',
        'ai_workspace_view', 'ai_quota_reached', 'paywall_view', 'subscribe_click', 'subscribe_success',
    ];

    private const BOT_UA = '/bot|crawl|spider|slurp|facebookexternalhit|preview|headless|lighthouse|pingdom|uptime|monitor|curl|wget|python|httpclient|okhttp|go-http|java\/|axios|node-fetch|postman|insomnia|scrapy/i';

    private const DEDUP_SECONDS = 1800;

    public function record(string $name, ?Request $request = null, array $attributes = []): bool
    {
        try {
            if (! in_array($name, self::EVENTS, true)) {
                return false;
            }

            $request ??= request();
            if ($request && $this->isBot($request)) {
                return false;
            }

            $customerId = $attributes['customer_id'] ?? $this->customerId($request);
            $visitor = $this->visitorKey($request, $customerId);
            $itemType = isset($attributes['item_type']) ? mb_substr((string) $attributes['item_type'], 0, 20) : null;
            $itemId = isset($attributes['item_id']) ? mb_substr((string) $attributes['item_id'], 0, 80) : null;

            if ($visitor !== null) {
                $dedupKey = 'funnel:'.sha1($name.'|'.$visitor.'|'.$itemType.'|'.$itemId);
                if (! Cache::add($dedupKey, 1, self::DEDUP_SECONDS)) {
                    return false;
                }
            }

            FunnelEvent::create([
                'name'        => $name,
                'customer_id' => $customerId,
                'visitor'     => $visitor,
                'item_type'   => $itemType,
                'item_id'     => $itemId,
                'props'       => $this->cleanProps($attributes['props'] ?? []),
                'created_at'  => now(),
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::warning('funnel tracking failed: '.$e->getMessage(), ['event' => $name]);

            return false;
        }
    }

    public function isBot(Request $request): bool
    {
        $ua = (string) $request->userAgent();

        return $ua === '' || (bool) preg_match(self::BOT_UA, $ua);
    }

    private function customerId(?Request $request): ?int
    {
        $id = auth()->guard('customer')->id() ?? $request?->user()?->getAuthIdentifier();

        return is_numeric($id) ? (int) $id : null;
    }

    private function visitorKey(?Request $request, ?int $customerId): ?string
    {
        $seed = null;
        if ($request && $request->hasSession() && $request->session()->isStarted()) {
            $seed = 's:'.$request->session()->getId();
        } elseif ($customerId) {
            $seed = 'c:'.$customerId;
        }

        return $seed ? substr(hash_hmac('sha256', $seed, (string) config('app.key')), 0, 32) : null;
    }

    /** Small scalar props only; no personal data. */
    private function cleanProps(array $props): ?array
    {
        $blocked = ['email', 'phone', 'name', 'full_name', 'prompt', 'message', 'address'];
        $clean = [];
        foreach ($props as $key => $value) {
            if (in_array(strtolower((string) $key), $blocked, true) || ! (is_scalar($value) || $value === null)) {
                continue;
            }
            $clean[mb_substr((string) $key, 0, 30)] = is_string($value) ? mb_substr($value, 0, 100) : $value;
        }

        return $clean ?: null;
    }
}
