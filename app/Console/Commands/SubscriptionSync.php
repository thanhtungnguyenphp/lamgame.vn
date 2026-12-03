<?php

namespace App\Console\Commands;

use App\Models\UserSubscription;
use App\Services\SubscriptionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * T-108: reconcile local subscriptions with PayPal, so a lost webhook never leaves a paid user without access
 * or a stale "pending" row behind. Scheduled hourly.
 *
 * - pending: ACTIVE on PayPal -> activate; never approved after 24 h or unknown to PayPal -> expired.
 * - active paid: ends_at follows PayPal's next billing time; cancelled/expired on PayPal -> handled.
 * - active past ends_at + 3 days grace -> expired.
 */
class SubscriptionSync extends Command
{
    protected $signature = 'subscription:sync {--dry-run : Only show what PayPal reports}';

    protected $description = 'Sync PayPal subscriptions with local plans (T-108)';

    public function handle(SubscriptionService $service): int
    {
        $subs = UserSubscription::with('plan')
            ->whereNotNull('paypal_subscription_id')
            ->where(fn ($q) => $q->where('status', 'pending')->orWhere('status', 'active'))
            ->orderBy('id')
            ->get();

        $rows = [];
        foreach ($subs as $sub) {
            if ($this->option('dry-run')) {
                $paypal = $service->fetchPaypalSubscription($sub->paypal_subscription_id);
                $result = 'dry-run: '.($paypal['status'] ?? 'error');
            } else {
                $result = $service->syncSubscription($sub);
            }
            $rows[] = [$sub->id, $sub->user_id, $sub->plan?->slug, $sub->status, $sub->created_at?->toDateString(), $result];
        }

        $expired = $this->option('dry-run') ? 0 : $service->expireOverdue();

        if ($rows) {
            $this->table(['sub', 'user', 'plan', 'status trước', 'tạo', 'kết quả'], $rows);
        }
        $this->info(count($rows).' subscription(s) checked, '.$expired.' expired by end date.');

        if (! $this->option('dry-run') && ($rows || $expired)) {
            Log::channel('subscription')->info('sync', ['checked' => count($rows), 'expired' => $expired, 'results' => array_count_values(array_column($rows, 5))]);
        }

        return self::SUCCESS;
    }
}
