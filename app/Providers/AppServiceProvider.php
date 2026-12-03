<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind custom Product model
        $this->app->bind(
            \Webkul\Product\Models\Product::class,
            \App\Models\Product::class
        );

        // Merge landing pages menu into Bagisto admin sidebar
        $this->mergeConfigFrom(base_path('config/menu-landing.php'), 'menu.admin');

        // Enable Debugbar only when the package exists and IP is allowed.
        $allowedIPs = array_map('trim', explode(',', (string) config('app.debug_allowed_ips')));
        $allowedIPs = array_filter($allowedIPs);

        if (! class_exists('Barryvdh\\Debugbar\\Facades\\Debugbar') || empty($allowedIPs)) {
            return;
        }

        // Resolve facade dynamically to avoid hard dependency at compile time.
        $debugbar = \Barryvdh\Debugbar\Facades\Debugbar::getFacadeRoot();

        if (in_array(Request::ip(), $allowedIPs)) {
            method_exists($debugbar, 'enable') && $debugbar->enable();
        } else {
            method_exists($debugbar, 'disable') && $debugbar->disable();
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // T-014: routes/api/ai-tools.php and ai-chat.php use 'throttle:ai'. Laravel parses that as the
        // `throttle` middleware with the named limiter "ai" (the 'throttle:ai' alias in bootstrap/app.php is
        // never used), and without this definition every authenticated AI request failed with HTTP 500
        // (MissingRateLimiterException). Same rule as App\Http\Middleware\AiRateLimit.
        RateLimiter::for('ai', function ($request) {
            $user = $request->user();

            return Limit::perMinute((int) config('ai-tools.rate_limit.per_minute', 30))
                ->by('ai-tools:'.($user?->getAuthIdentifier() ?? $request->ip()))
                ->response(fn ($request, array $headers) => response()->json([
                    'error'       => 'rate_limited',
                    'message'     => 'Quá nhiều yêu cầu. Vui lòng đợi '.($headers['Retry-After'] ?? 60).' giây.',
                    'retry_after' => (int) ($headers['Retry-After'] ?? 60),
                ], 429, $headers));
        });

        // Auto-hash API token when creating admin
        \Webkul\User\Models\Admin::observe(\App\Observers\AdminObserver::class);

        // Force HTTPS for all URLs when behind proxy (Cloudflare)
        if (config('app.env') === 'production' || request()->header('CF-Visitor')) {
            URL::forceScheme('https');
        }
        
        // Also force HTTPS if X-Forwarded-Proto header is present
        if (request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }

        // Set default pagination view
        Paginator::defaultView('pagination.custom');
        Paginator::defaultSimpleView('pagination.simple-custom');
        
        ParallelTesting::setUpTestDatabase(function (string $database, int $token) {
            Artisan::call('db:seed');
        });

        // Preserve seller_id when admin updates product
        \Event::listen('catalog.product.update.before', \App\Listeners\PreserveSellerIdOnProductUpdate::class);
        
        // Send email notification to seller when new order is placed
        \Event::listen('checkout.order.save.after', \App\Listeners\SendSellerOrderNotification::class);

        // T-103: note under the cart/checkout total that payment is in USD (VND is display-only).
        foreach (['bagisto.shop.checkout.onepage.summary.grand_total.after', 'bagisto.shop.checkout.cart.summary.grand_total.after'] as $hook) {
            \Event::listen($hook, fn ($viewRenderEventManager) => $viewRenderEventManager->addTemplate('partials.checkout-currency-note'));
        }

        // T-005: funnel tracking (add to cart) and server-side GA4 purchase for paid orders.
        \Event::listen('checkout.cart.add.after', \App\Listeners\Analytics\TrackAddToCart::class);
        \Event::listen('checkout.order.save.after', \App\Listeners\Analytics\TrackPaidOrder::class);
        \Event::listen('sales.order.update-status.after', \App\Listeners\Analytics\TrackPaidOrder::class);

        // Create seller earnings when order is completed
        \Event::listen('sales.order.update-status.after', \App\Listeners\CreateSellerEarningOnOrderComplete::class);

        // Generate license keys for buyer when order is completed (FEAT-01)
        \Event::listen('sales.order.update-status.after', \App\Listeners\GenerateLicenseOnOrderComplete::class);

        // Reverse seller earnings when order is canceled/refunded (DATA-06)
        \Event::listen('sales.order.update-status.after', \App\Listeners\ReverseEarningOnOrderCancel::class);
    }
}
