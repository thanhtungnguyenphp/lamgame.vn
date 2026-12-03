<?php

namespace App\Services;

use App\Models\SubscriptionPlan;
use App\Models\SubscriptionTransaction;
use App\Models\SubscriptionUsage;
use App\Models\UserSubscription;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SubscriptionService
{
    /**
     * Lấy subscription active của user. Null = chưa subscribe.
     */
    public function getActiveSubscription(int $userId): ?UserSubscription
    {
        return UserSubscription::forUser($userId)
            ->active()
            ->with('plan')
            ->latest('id')
            ->first();
    }

    /**
     * Lấy plan hiện tại của user (default: null = no plan).
     */
    public function getUserPlan(int $userId): ?SubscriptionPlan
    {
        return $this->getActiveSubscription($userId)?->plan;
    }

    /**
     * Kiểm tra user có thể dùng feature không + trả quota info.
     */
    public function checkQuota(int $userId, string $feature): array
    {
        $plan = $this->getUserPlan($userId);

        if (!$plan) {
            return ['allowed' => false, 'limit' => 0, 'used' => 0, 'plan' => null];
        }

        $limit = $plan->getFeatureLimit($feature);
        $used = SubscriptionUsage::getUsed($userId, $feature);

        $allowed = $limit === -1 || ($limit > 0 && $used < $limit);

        // Boolean features (true/false)
        if (is_bool($plan->features[$feature] ?? null)) {
            $allowed = $plan->features[$feature];
        }

        return [
            'allowed' => $allowed,
            'limit'   => $limit,
            'used'    => $used,
            'plan'    => $plan->slug,
        ];
    }

    /**
     * Consume 1 unit of a feature quota. Return false nếu hết.
     */
    public function useQuota(int $userId, string $feature): bool
    {
        $plan = $this->getUserPlan($userId);
        if (!$plan) return false;

        $limit = $plan->getFeatureLimit($feature);

        // Boolean feature
        if (is_bool($plan->features[$feature] ?? null)) {
            return $plan->features[$feature];
        }

        return SubscriptionUsage::incrementUsage($userId, $feature, $limit);
    }

    /**
     * Subscribe user vào gói Free (không cần PayPal).
     */
    /**
     * T-014: customers without any active plan get the Free plan the first time they use AI, so the
     * trial works without first visiting /ai-tools/subscribe. Customers with a plan are not touched.
     */
    public function ensurePlan(int $userId): ?SubscriptionPlan
    {
        if ($plan = $this->getUserPlan($userId)) {
            return $plan;
        }

        try {
            return $this->subscribeFree($userId)->plan;
        } catch (\Throwable $e) {
            Log::warning('Could not activate the Free plan', ['user' => $userId, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Activate the Free plan. T-108: refuses to replace an active paid plan, because PayPal would keep billing
     * it (cancel the paid plan first).
     *
     * @throws \DomainException 'paid_plan_active'
     */
    public function subscribeFree(int $userId): UserSubscription
    {
        $current = $this->getActiveSubscription($userId);
        if ($current && $current->isPaid()) {
            throw new \DomainException('paid_plan_active');
        }

        UserSubscription::forUser($userId)->active()->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        $plan = SubscriptionPlan::where('slug', 'free')->firstOrFail();

        return UserSubscription::create([
            'user_id'    => $userId,
            'plan_id'    => $plan->id,
            'status'     => 'active',
            'starts_at'  => now(),
            'ends_at'    => null, // Free không hết hạn
        ]);
    }

    /**
     * Tạo PayPal subscription cho gói paid.
     * Return PayPal approval URL để redirect user.
     */
    public function createPaypalSubscription(int $userId, string $planSlug): ?array
    {
        $plan = SubscriptionPlan::where('slug', $planSlug)->active()->firstOrFail();

        if ($plan->price <= 0) {
            $sub = $this->subscribeFree($userId);
            return ['subscription_id' => $sub->id, 'status' => 'active', 'approval_url' => null];
        }

        if (!$plan->paypal_plan_id) {
            Log::error("PayPal plan_id not set for plan: {$planSlug}");
            return null;
        }

        $token = $this->getPaypalAccessToken();
        if (!$token) return null;

        $baseUrl = config('subscription.paypal.base_url');

        $response = Http::withToken($token)->post("{$baseUrl}/v1/billing/subscriptions", [
            'plan_id'             => $plan->paypal_plan_id,
            'application_context' => [
                'brand_name'          => config('app.name', 'LamGame'),
                'return_url'          => config('subscription.paypal.return_url'),
                'cancel_url'          => config('subscription.paypal.cancel_url'),
                'shipping_preference' => 'NO_SHIPPING',
                'user_action'         => 'SUBSCRIBE_NOW',
            ],
        ]);

        if (!$response->successful()) {
            Log::error('PayPal create subscription failed', ['body' => $response->body()]);
            return null;
        }

        $data = $response->json();
        $approvalUrl = collect($data['links'] ?? [])->firstWhere('rel', 'approve')['href'] ?? null;

        // Tạo pending subscription
        $sub = UserSubscription::create([
            'user_id'                => $userId,
            'plan_id'                => $plan->id,
            'paypal_subscription_id' => $data['id'],
            'status'                 => 'pending',
        ]);

        return [
            'subscription_id' => $sub->id,
            'paypal_id'       => $data['id'],
            'approval_url'    => $approvalUrl,
            'status'          => 'pending',
        ];
    }

    /**
     * Activate (or refresh) a PayPal subscription. Called by the return URL, the ACTIVATED webhook, a
     * completed payment and subscription:sync, possibly at the same time, so it is idempotent and locked.
     *
     * T-108:
     * - ends_at = PayPal's next billing time (falls back to +1 month).
     * - The user's other active plans are replaced; paid ones are also cancelled on PayPal, so a plan change
     *   never bills twice.
     * - Already active: only ends_at is refreshed.
     */
    public function activateSubscription(string $paypalSubscriptionId, ?array $paypal = null): ?UserSubscription
    {
        if ($paypalSubscriptionId === '') {
            return null;
        }

        $paypal ??= $this->fetchPaypalSubscription($paypalSubscriptionId);
        $next = $this->nextBillingTime($paypal);

        $result = DB::transaction(function () use ($paypalSubscriptionId, $next) {
            $sub = UserSubscription::where('paypal_subscription_id', $paypalSubscriptionId)->lockForUpdate()->first();
            if (! $sub) {
                return null;
            }

            if ($sub->status === 'active' && ! ($sub->ends_at && $sub->ends_at->lt(now()->subDays(UserSubscription::GRACE_DAYS)))) {
                if ($next && (! $sub->ends_at || $next->gt($sub->ends_at))) {
                    $sub->update(['ends_at' => $next]);
                }

                return [$sub, false, []];
            }

            $replaced = UserSubscription::forUser($sub->user_id)->active()->where('id', '!=', $sub->id)->with('plan')->get();
            foreach ($replaced as $old) {
                $old->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            }

            $sub->update([
                'status'       => 'active',
                'starts_at'    => now(),
                'ends_at'      => $next ?? now()->addMonth(),
                'cancelled_at' => null,
            ]);

            return [$sub, true, $replaced];
        });

        if (! $result) {
            return null;
        }
        [$sub, $activatedNow, $replaced] = $result;

        if (! $activatedNow) {
            return $sub;
        }

        // Outside the transaction: PayPal calls must not hold the row lock.
        foreach ($replaced as $old) {
            if ($old->paypal_subscription_id && $old->paypal_subscription_id !== $paypalSubscriptionId && $old->isPaid()) {
                $this->cancelPaypalSubscription($old->paypal_subscription_id, 'Changed to plan '.($sub->plan?->slug ?? '?'));
            }
        }

        $plan = $sub->plan;
        app(\App\Services\Analytics\FunnelTracker::class)->record('subscribe_success', null, [
            'customer_id' => $sub->user_id,
            'item_type'   => 'plan',
            'item_id'     => $plan?->slug,
            'props'       => ['price' => (float) ($plan?->price ?? 0), 'currency' => 'USD'],
        ]);
        app(\App\Services\Analytics\Ga4MeasurementProtocol::class)->send('sub:'.$sub->id, 'subscribe_success', [
            'transaction_id' => 'sub-'.$sub->id,
            'value'          => (float) ($plan?->price ?? 0),
            'currency'       => 'USD',
            'plan'           => $plan?->slug,
        ]);

        Log::channel('subscription')->info('activated', ['sub' => $sub->id, 'user' => $sub->user_id, 'plan' => $plan?->slug, 'ends_at' => (string) $sub->ends_at]);

        return $sub;
    }

    /**
     * T-108: PayPal subscription details; ['status' => 'NOT_FOUND'] when PayPal has no such subscription,
     * null on any other error.
     */
    public function fetchPaypalSubscription(string $paypalSubscriptionId): ?array
    {
        $token = $this->getPaypalAccessToken();
        if (! $token) {
            return null;
        }

        try {
            $response = Http::withToken($token)->acceptJson()->timeout(15)
                ->get(config('subscription.paypal.base_url').'/v1/billing/subscriptions/'.rawurlencode($paypalSubscriptionId));
        } catch (\Throwable $e) {
            Log::channel('subscription')->warning('fetch failed', ['paypal' => $paypalSubscriptionId, 'error' => $e->getMessage()]);

            return null;
        }

        if ($response->status() === 404) {
            return ['status' => 'NOT_FOUND'];
        }

        return $response->successful() ? $response->json() : null;
    }

    /**
     * T-108: bring one local subscription in line with PayPal (used by subscription:sync and the return URL).
     *
     * @return string what happened: active, waiting, expired_unpaid, cancelled, expired, suspended, not_found,
     *                not_found_active, error, skip
     */
    public function syncSubscription(UserSubscription $sub): string
    {
        if (! $sub->paypal_subscription_id) {
            return 'skip';
        }

        $paypal = $this->fetchPaypalSubscription($sub->paypal_subscription_id);
        if ($paypal === null) {
            return 'error';
        }

        $status = $paypal['status'] ?? 'UNKNOWN';
        $pendingTooLong = $sub->status === 'pending' && $sub->created_at && $sub->created_at->lt(now()->subDay());

        switch ($status) {
            case 'ACTIVE':
                $this->activateSubscription($sub->paypal_subscription_id, $paypal);

                return 'active';

            case 'APPROVAL_PENDING':
            case 'APPROVED':
                if ($pendingTooLong) {
                    $sub->update(['status' => 'expired']);

                    return 'expired_unpaid';
                }

                return 'waiting';

            case 'SUSPENDED':
                // Payment failed; PayPal retries. Access continues until ends_at + grace.
                Log::channel('subscription')->warning('suspended on PayPal', ['sub' => $sub->id]);

                return 'suspended';

            case 'CANCELLED':
                $this->cancelSubscription($sub->paypal_subscription_id);

                return 'cancelled';

            case 'EXPIRED':
                $sub->update(['status' => 'expired']);

                return 'expired';

            case 'NOT_FOUND':
                if ($sub->status === 'pending') {
                    $sub->update(['status' => 'expired']);

                    return 'not_found';
                }
                Log::channel('subscription')->error('active subscription not found on PayPal', ['sub' => $sub->id, 'paypal' => $sub->paypal_subscription_id]);

                return 'not_found_active';
        }

        return 'error';
    }

    /**
     * T-108: active plans past ends_at + grace become expired (the user falls back to Free on next AI use).
     */
    public function expireOverdue(): int
    {
        return UserSubscription::where('status', 'active')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now()->subDays(UserSubscription::GRACE_DAYS))
            ->update(['status' => 'expired', 'updated_at' => now()]);
    }

    private function nextBillingTime(?array $paypal): ?Carbon
    {
        $next = $paypal['billing_info']['next_billing_time'] ?? null;

        try {
            return $next ? Carbon::parse($next)->setTimezone(config('app.timezone')) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Cancel on PayPal; true when cancelled or already not active there.
     */
    private function cancelPaypalSubscription(string $paypalSubscriptionId, string $reason): bool
    {
        $token = $this->getPaypalAccessToken();
        if (! $token) {
            return false;
        }

        $response = Http::withToken($token)->acceptJson()->timeout(15)->post(
            config('subscription.paypal.base_url').'/v1/billing/subscriptions/'.rawurlencode($paypalSubscriptionId).'/cancel',
            ['reason' => mb_substr($reason, 0, 120)]
        );

        // 422 SUBSCRIPTION_STATUS_INVALID = already cancelled/expired; 404 = unknown.
        $ok = $response->status() === 204 || $response->successful() || in_array($response->status(), [404, 422], true);
        Log::channel('subscription')->info('cancel on PayPal', ['paypal' => $paypalSubscriptionId, 'http' => $response->status(), 'reason' => $reason]);

        return $ok;
    }

    /**
     * Verify PayPal webhook signature.
     */
    public function verifyWebhookSignature(Request $request): bool
    {
        $webhookId = config('subscription.paypal.webhook_id');
        if (!$webhookId) {
            Log::error('PAYPAL_WEBHOOK_ID not configured — rejecting webhook');
            return false;
        }

        // Thiếu PayPal headers → không phải request từ PayPal
        if (!$request->header('PAYPAL-TRANSMISSION-ID')) {
            return false;
        }

        try {
            $token = $this->getPaypalAccessToken();
            if (!$token) return false;

            $baseUrl = config('subscription.paypal.base_url');

            // T-108: PayPal verifies the signature over the exact event JSON it sent. Re-encoding the parsed
            // array can change numbers/escaping and fail verification, so the raw body is embedded as is.
            $raw = (string) $request->getContent();
            if ($raw === '' || ! is_array(json_decode($raw, true))) {
                return false;
            }
            $meta = json_encode([
                'auth_algo'         => $request->header('PAYPAL-AUTH-ALGO'),
                'cert_url'          => $request->header('PAYPAL-CERT-URL'),
                'transmission_id'   => $request->header('PAYPAL-TRANSMISSION-ID'),
                'transmission_sig'  => $request->header('PAYPAL-TRANSMISSION-SIG'),
                'transmission_time' => $request->header('PAYPAL-TRANSMISSION-TIME'),
                'webhook_id'        => $webhookId,
            ], JSON_UNESCAPED_SLASHES);
            $body = substr($meta, 0, -1).',"webhook_event":'.$raw.'}';

            $response = Http::withToken($token)->timeout(15)
                ->withBody($body, 'application/json')
                ->post("{$baseUrl}/v1/notifications/verify-webhook-signature");

            return $response->successful() && ($response->json('verification_status') === 'SUCCESS');
        } catch (\Exception $e) {
            Log::error('PayPal webhook verify error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Xử lý PayPal webhook event (signature already verified).
     */
    public function handleWebhook(array $event): void
    {
        $type = $event['event_type'] ?? '';
        $resource = $event['resource'] ?? [];

        Log::channel('subscription')->info('webhook', ['type' => $type, 'resource' => $resource['id'] ?? null, 'event' => $event['id'] ?? null]);

        match ($type) {
            'BILLING.SUBSCRIPTION.ACTIVATED' => $this->activateSubscription($resource['id'] ?? '', $resource ?: null),

            // T-108: a cancelled plan stays usable until the end of the paid period.
            'BILLING.SUBSCRIPTION.CANCELLED' => $this->cancelSubscription($resource['id'] ?? ''),

            // Payment failed; PayPal retries. Access continues until ends_at + grace, then expires.
            'BILLING.SUBSCRIPTION.SUSPENDED' => Log::channel('subscription')->warning('suspended', ['paypal' => $resource['id'] ?? null]),

            'BILLING.SUBSCRIPTION.EXPIRED' => UserSubscription::where('paypal_subscription_id', $resource['id'] ?? '')->update(['status' => 'expired']),

            'PAYMENT.SALE.COMPLETED' => $this->recordPayment($resource),

            default => Log::channel('subscription')->info("Unhandled PayPal webhook: {$type}"),
        };
    }

    /**
     * Mark a subscription cancelled (webhook or user). T-108: an active paid plan keeps working until ends_at;
     * the status stays "active" with cancelled_at set, and expireOverdue() ends it. Pending ones end now.
     */
    public function cancelSubscription(string $paypalSubscriptionId): void
    {
        $sub = UserSubscription::where('paypal_subscription_id', $paypalSubscriptionId)->first();
        if (! $sub || ($sub->cancelled_at && $sub->status !== 'pending')) {
            return; // unknown or already handled (webhooks are retried)
        }

        $keepUntilPaidEnd = $sub->status === 'active' && $sub->ends_at && $sub->ends_at->isFuture();
        $sub->update([
            'status'       => $keepUntilPaidEnd ? 'active' : 'cancelled',
            'cancelled_at' => now(),
        ]);

        SubscriptionTransaction::create([
            'subscription_id' => $sub->id,
            'paypal_transaction_id' => $paypalSubscriptionId,
            'amount' => 0,
            'currency' => 'USD',
            'status' => 'cancelled',
            'paypal_data' => ['event' => 'cancelled', 'access_until' => $keepUntilPaidEnd ? (string) $sub->ends_at : null, 'timestamp' => now()->toIso8601String()],
        ]);
    }

    /**
     * Cancel the user's paid subscription on PayPal. The plan keeps working until the paid period ends.
     */
    public function cancelOnPaypal(int $userId): bool
    {
        $sub = $this->getActiveSubscription($userId);
        if (! $sub || ! $sub->paypal_subscription_id) {
            return false;
        }

        if (! $this->cancelPaypalSubscription($sub->paypal_subscription_id, 'User requested cancellation')) {
            Log::error('PayPal cancel subscription failed', ['sub' => $sub->id]);

            return false;
        }

        $this->cancelSubscription($sub->paypal_subscription_id);

        return true;
    }

    /**
     * PAYMENT.SALE.COMPLETED. T-108: idempotent (PayPal retries webhooks); ends_at follows PayPal's next
     * billing time; a payment for a still-pending subscription activates it.
     */
    private function recordPayment(array $resource): void
    {
        $paypalSubId = $resource['billing_agreement_id'] ?? null;
        $saleId = $resource['id'] ?? null;
        if (! $paypalSubId || ! $saleId) {
            return;
        }

        $sub = UserSubscription::where('paypal_subscription_id', $paypalSubId)->first();
        if (! $sub) {
            Log::channel('subscription')->warning('payment for unknown subscription', ['paypal' => $paypalSubId, 'sale' => $saleId]);

            return;
        }

        if (SubscriptionTransaction::where('paypal_transaction_id', $saleId)->exists()) {
            return;
        }

        SubscriptionTransaction::create([
            'subscription_id'      => $sub->id,
            'paypal_transaction_id' => $saleId,
            'amount'               => $resource['amount']['total'] ?? 0,
            'currency'             => $resource['amount']['currency'] ?? 'USD',
            'status'               => 'completed',
            'paypal_data'          => $resource,
        ]);

        $paypal = $this->fetchPaypalSubscription($paypalSubId);
        if ($sub->status !== 'active' && ($paypal['status'] ?? null) === 'ACTIVE') {
            $this->activateSubscription($paypalSubId, $paypal);

            return;
        }

        $next = $this->nextBillingTime($paypal);
        $sub->update(['ends_at' => $next ?? ($sub->ends_at && $sub->ends_at->isFuture() ? $sub->ends_at : now())->copy()->addMonth()]);
    }

    private function getPaypalAccessToken(): ?string
    {
        $clientId = config('subscription.paypal.client_id');
        $secret = config('subscription.paypal.client_secret');
        $baseUrl = config('subscription.paypal.base_url');

        $response = Http::asForm()
            ->withBasicAuth($clientId, $secret)
            ->post("{$baseUrl}/v1/oauth2/token", ['grant_type' => 'client_credentials']);

        if ($response->successful()) {
            return $response->json('access_token');
        }

        Log::error('PayPal OAuth failed', ['body' => $response->body()]);
        return null;
    }
}
