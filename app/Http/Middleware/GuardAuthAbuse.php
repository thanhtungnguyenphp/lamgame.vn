<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * T-003: protection for sign-up, sign-in and other abuse-prone public POST endpoints.
 *
 * 1. Rate limiting per client IP (the "api" group has no default throttle).
 * 2. Extra checks on POST /auth/register (used by the sign-up bots) and POST /customer/register:
 *    honeypot field, signed form timestamp (too fast = bot), random-looking names,
 *    and Cloudflare Turnstile when TURNSTILE_SECRET_KEY is configured.
 *
 * Bots that trip the honeypot, the timing trap or the name check get a normal-looking
 * success response, so they do not learn what was detected and no mail is sent.
 */
class GuardAuthAbuse
{
    /**
     * bucket => [paths, max attempts, window in seconds]
     * Paths use Request::is() patterns and only POST requests are counted.
     */
    private const LIMITS = [
        'register' => [['auth/register', 'customer/register', 'employer/register', 'api/auth/register'], 8, 3600],
        'login' => [['auth/login', 'customer/login', 'api/auth/login', 'api/customer/login'], 20, 60],
        'password' => [['auth/forgot-password', 'auth/reset-password', 'customer/forgot-password', 'api/auth/forgot-password', 'api/auth/reset-password'], 5, 3600],
        'content' => [['api/product/*/review', 'api/v1/blog/comment/store', 'api/course/register', 'api/course/status'], 10, 60],
        'license' => [['api/licenses/verify'], 30, 60],
    ];

    /** Max logins per minute for the same IP + e-mail (slows down password guessing). */
    private const LOGIN_PER_EMAIL = 5;

    private const MIN_FORM_SECONDS = 3;

    private const MAX_FORM_SECONDS = 86400;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        foreach (self::LIMITS as $bucket => [$paths, $max, $decay]) {
            if (! $request->is(...$paths)) {
                continue;
            }

            $ip = $this->clientIp($request);

            if ($retry = $this->hit("{$bucket}:{$ip}", $max, $decay)) {
                return $this->tooManyRequests($request, $bucket, $retry);
            }

            if ($bucket === 'login' && ($email = strtolower((string) $request->input('email'))) !== '') {
                if ($retry = $this->hit('login-email:'.sha1($ip.'|'.$email), self::LOGIN_PER_EMAIL, 60)) {
                    return $this->tooManyRequests($request, 'login', $retry);
                }
            }

            break;
        }

        // Both web sign-up forms render partials/anti-bot-fields.blade.php.
        if ($request->is('auth/register', 'customer/register')) {
            if ($response = $this->rejectBot($request)) {
                return $response;
            }
        }

        // Both web sign-in forms render partials/turnstile-widget.blade.php (owner request, 05/12/2026).
        // The JSON login API (checkout modal, mobile apps) cannot show a widget and keeps the rate limits only.
        if ($request->is('auth/login', 'customer/login') && config('services.turnstile.secret') && ! $this->turnstileOk($request)) {
            return $this->visibleReject($request, 'turnstile_login', 'Không xác minh được bạn là người thật. Vui lòng thử lại.');
        }

        return $next($request);
    }

    /**
     * Returns null when the attempt is allowed (and counted), or the seconds to wait.
     */
    private function hit(string $key, int $max, int $decay): ?int
    {
        $key = 'auth-abuse:'.$key;

        if (RateLimiter::tooManyAttempts($key, $max)) {
            return RateLimiter::availableIn($key);
        }

        RateLimiter::hit($key, $decay);

        return null;
    }

    private function rejectBot(Request $request): ?Response
    {
        // Honeypot: real users never see or fill this field.
        if ($request->filled('company_url')) {
            return $this->silentReject($request, 'honeypot');
        }

        // Signed timestamp of when the form was rendered.
        $age = $this->formAge((string) $request->input('form_token'));

        if ($age === null) {
            return $this->visibleReject($request, 'no_token', 'Biểu mẫu đã hết hạn hoặc không hợp lệ. Vui lòng tải lại trang và thử lại.');
        }

        if ($age < self::MIN_FORM_SECONDS) {
            return $this->silentReject($request, 'too_fast');
        }

        if ($age > self::MAX_FORM_SECONDS) {
            return $this->visibleReject($request, 'expired', 'Biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.');
        }

        // The bots use random lowercase strings such as "mqhoxwxzjx myzuenfqmx" for both names.
        $first = (string) $request->input('first_name');
        $last = (string) $request->input('last_name');

        if (preg_match('/^[a-z]{8,}$/', $first) && preg_match('/^[a-z]{8,}$/', $last)) {
            return $this->silentReject($request, 'random_name');
        }

        if (config('services.turnstile.secret') && ! $this->turnstileOk($request)) {
            return $this->visibleReject($request, 'turnstile', 'Không xác minh được bạn là người thật. Vui lòng thử lại.');
        }

        return null;
    }

    /** Age in seconds of a form_token, or null when it is missing or not valid. */
    private function formAge(string $token): ?int
    {
        if ($token === '') {
            return null;
        }

        try {
            $issuedAt = (int) Crypt::decryptString($token);
        } catch (\Throwable) {
            return null;
        }

        return $issuedAt > 0 ? max(0, now()->timestamp - $issuedAt) : null;
    }

    /** Verifies the Turnstile token. A Cloudflare outage must not block every sign-up (fail open). */
    private function turnstileOk(Request $request): bool
    {
        $token = (string) $request->input('cf-turnstile-response');

        if ($token === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('services.turnstile.secret'),
                'response' => $token,
                'remoteip' => $this->clientIp($request),
            ]);

            if ($response->serverError()) {
                $this->record('turnstile_unavailable', $request);

                return true;
            }

            return $response->json('success') === true;
        } catch (\Throwable) {
            $this->record('turnstile_unavailable', $request);

            return true;
        }
    }

    /** Cloudflare sets CF-Connecting-IP; X-Forwarded-For can be forged because all proxies are trusted. */
    private function clientIp(Request $request): string
    {
        $ip = (string) $request->header('CF-Connecting-IP');

        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : (string) $request->ip();
    }

    private function silentReject(Request $request, string $reason): Response
    {
        $this->record($reason, $request);
        $message = 'Đăng ký thành công! Vui lòng kiểm tra email để xác thực tài khoản.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect(route('auth.login'))->with('success', $message);
    }

    private function visibleReject(Request $request, string $reason, string $message): Response
    {
        $this->record($reason, $request);

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return back()->withErrors(['email' => $message])->withInput($request->except('password', 'password_confirmation', 'form_token'));
    }

    private function tooManyRequests(Request $request, string $bucket, int $retryAfter): Response
    {
        $this->record('rate_limit_'.$bucket, $request);
        $minutes = max(1, (int) ceil($retryAfter / 60));
        $message = "Bạn thao tác quá nhanh. Vui lòng thử lại sau {$minutes} phút.";

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['success' => false, 'message' => $message], 429)->header('Retry-After', (string) $retryAfter);
        }

        return back()->withErrors(['email' => $message])->withInput($request->except('password', 'password_confirmation', 'form_token'));
    }

    /** Daily counters in cache plus a dedicated log file, to measure how well the guard works. */
    private function record(string $reason, Request $request): void
    {
        $key = 'auth_abuse_blocked:'.$reason.':'.now()->format('Y-m-d');
        Cache::add($key, 0, now()->addDays(14));
        Cache::increment($key);

        try {
            Log::build(['driver' => 'single', 'path' => storage_path('logs/auth-guard.log'), 'level' => 'debug'])
                ->warning('auth_guard', [
                    'reason' => $reason,
                    'path' => $request->path(),
                    'ip' => $this->clientIp($request),
                    'email_domain' => substr(strrchr((string) $request->input('email'), '@') ?: '', 1),
                ]);
        } catch (\Throwable) {
            // Logging must never break the request.
        }
    }
}
