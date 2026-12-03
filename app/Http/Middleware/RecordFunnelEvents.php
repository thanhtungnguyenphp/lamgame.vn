<?php

namespace App\Http\Middleware;

use App\Services\Analytics\FunnelTracker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * T-005: records page-level funnel steps by route name after a successful response.
 * Business outcomes (sign-ups, paid orders, AI runs, subscriptions) come from their own tables.
 */
class RecordFunnelEvents
{
    /** route name => [event, HTTP method] */
    private const ROUTES = [
        'lamgame.source-game.detail'  => ['view_item', 'GET'],
        'shop.checkout.onepage.index' => ['begin_checkout', 'GET'],
        'lamgame.ai-chat'             => ['ai_workspace_view', 'GET'],
        'lamgame.ai-tools'            => ['paywall_view', 'GET'],
        'lamgame.ai-subscribe'        => ['subscribe_click', 'GET'],
        'lamgame.ai-subscribe.store'  => ['subscribe_click', 'POST'],
        'api.subscription.subscribe'  => ['subscribe_click', 'POST'],
    ];

    public function __construct(private FunnelTracker $tracker) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $route = $request->route();
        $name = $route?->getName();
        if (! $name || ! isset(self::ROUTES[$name])) {
            return $response;
        }

        [$event, $method] = self::ROUTES[$name];
        $status = $response->getStatusCode();
        if ($request->method() !== $method || $status >= 400) {
            return $response;
        }

        $attributes = match ($event) {
            'view_item'       => ['item_type' => 'source_game', 'item_id' => $route->parameter('slug')],
            'paywall_view'    => ['props' => ['source' => 'pricing_page']],
            'subscribe_click' => ['item_type' => 'plan', 'item_id' => $request->input('plan', $request->input('plan_slug'))],
            default           => [],
        };

        $this->tracker->record($event, $request, $attributes);

        return $response;
    }
}
