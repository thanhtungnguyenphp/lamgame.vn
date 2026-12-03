<?php

namespace App\Services\Analytics;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * T-005: weekly business report. Outcomes come from the business tables (source of truth), intermediate
 * steps from funnel_events. Same queries as docs/roadmap-2026-12/reports/weekly.sql.
 *
 * Test data is excluded: e-mails at yopmail.com, *.invalid and example.* domains.
 */
class FunnelReportService
{
    private const PAID_ORDER = ['processing', 'completed'];

    private const TEST_EMAIL_SQL = "(%s LIKE '%%@yopmail.com' OR %s LIKE '%%.invalid' OR %s LIKE '%%@example.%%')";

    /**
     * Report for one ISO week (Monday 00:00 to next Monday 00:00, app timezone), with the previous week for comparison.
     */
    public function week(?Carbon $anyDayInWeek = null): array
    {
        $from = ($anyDayInWeek ?? now()->subWeek())->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $to = $from->copy()->addWeek();

        $current = $this->range($from, $to);
        $previous = $this->range($from->copy()->subWeek(), $from);

        return [
            'week'      => $from->isoFormat('GGGG-[W]WW'),
            'from'      => $from->toDateString(),
            'to'        => $to->copy()->subDay()->toDateString(),
            'timezone'  => config('app.timezone'),
            'generated' => now()->toIso8601String(),
            'current'   => $current,
            'previous'  => $previous,
        ];
    }

    /**
     * Metrics for [from, to).
     */
    public function range(Carbon $from, Carbon $to): array
    {
        $between = [$from, $to->copy()->subSecond()];

        // ---- Sign-ups ----
        $signups = DB::table('customers')
            ->whereBetween('created_at', $between)
            ->whereRaw('NOT '.$this->testEmail('email'))
            ->selectRaw('COUNT(*) as total, SUM(is_verified = 1) as verified')
            ->first();

        // ---- Marketplace ----
        $orders = DB::table('orders')
            ->whereBetween('created_at', $between)
            ->whereRaw('NOT '.$this->testEmail('customer_email'))
            ->selectRaw("COUNT(*) as placed,
                SUM(status IN ('processing','completed')) as paid,
                SUM(status IN ('processing','completed') AND base_grand_total > 0) as paid_nonzero,
                SUM(status = 'pending') as pending,
                SUM(status IN ('canceled','closed','fraud')) as cancelled")
            ->first();

        $revenue = DB::table('orders')
            ->whereBetween('created_at', $between)
            ->whereIn('status', self::PAID_ORDER)
            ->whereRaw('NOT '.$this->testEmail('customer_email'))
            // T-103: base amounts (USD). Old test orders #1-#3 had a VND base and are excluded as test e-mails.
            ->groupBy('base_currency_code')
            ->selectRaw('base_currency_code as currency, SUM(base_grand_total) as amount, COUNT(*) as orders')
            ->get()
            ->map(fn ($r) => ['currency' => $r->currency, 'amount' => round((float) $r->amount, 2), 'orders' => (int) $r->orders])
            ->values()->all();

        // ---- Funnel steps (unique visitors and raw counts) ----
        $steps = DB::table('funnel_events')
            ->whereBetween('created_at', $between)
            ->groupBy('name')
            ->selectRaw('name, COUNT(*) as events, COUNT(DISTINCT COALESCE(visitor, CONCAT(\'c\', customer_id), CONCAT(\'e\', id))) as visitors')
            ->get()
            ->keyBy('name');
        $step = fn (string $name, string $field = 'visitors') => (int) ($steps[$name]->{$field} ?? 0);

        $topItems = DB::table('funnel_events')
            ->whereBetween('created_at', $between)
            ->where('name', 'view_item')
            ->groupBy('item_id')
            ->selectRaw('item_id, COUNT(DISTINCT visitor) as visitors')
            ->orderByDesc('visitors')->limit(10)->get()
            ->map(fn ($r) => ['slug' => $r->item_id, 'visitors' => (int) $r->visitors])->all();

        // ---- AI ----
        $ai = DB::table('ai_tool_histories')
            ->whereBetween('created_at', $between)
            ->selectRaw("COUNT(*) as runs, SUM(status = 'completed') as completed, SUM(status = 'failed') as failed,
                COUNT(DISTINCT customer_id) as users, COUNT(DISTINCT CASE WHEN status = 'completed' THEN customer_id END) as users_success,
                SUM(COALESCE(cost_usd, 0)) as cost_usd")
            ->first();

        $aiByTool = DB::table('ai_tool_histories')
            ->whereBetween('created_at', $between)
            ->groupBy('tool_type')
            ->selectRaw("tool_type, COUNT(*) as runs, SUM(status = 'failed') as failed, COUNT(DISTINCT customer_id) as users, SUM(COALESCE(cost_usd, 0)) as cost_usd")
            ->orderByDesc('runs')->get()
            ->map(fn ($r) => ['tool' => $r->tool_type, 'runs' => (int) $r->runs, 'failed' => (int) $r->failed,
                'users' => (int) $r->users, 'cost_usd' => round((float) $r->cost_usd, 4)])->all();

        // ---- Subscriptions (paid plans only) ----
        $paidSubs = fn () => DB::table('user_subscriptions as us')
            ->join('subscription_plans as p', 'p.id', '=', 'us.plan_id')
            ->where('p.price', '>', 0);

        $newPaid = $paidSubs()->where('us.status', 'active')->whereBetween('us.starts_at', $between)->count();
        $cancelledPaid = $paidSubs()->whereBetween('us.cancelled_at', $between)->count();
        $activeAtEnd = $paidSubs()
            ->where('us.status', 'active')
            ->where('us.starts_at', '<', $to)
            ->where(fn ($q) => $q->whereNull('us.ends_at')->orWhere('us.ends_at', '>=', $to->copy()->subSecond()))
            ->selectRaw('COUNT(*) as subs, SUM(p.price) as mrr')
            ->first();
        $byPlan = $paidSubs()
            ->where('us.status', 'active')
            ->where('us.starts_at', '<', $to)
            ->groupBy('p.slug')
            ->selectRaw('p.slug as plan, COUNT(*) as subs')
            ->pluck('subs', 'plan')->map(fn ($v) => (int) $v)->all();

        $rate = fn ($num, $den) => $den > 0 ? round($num / $den, 4) : null;

        $paidOrders = (int) $orders->paid;
        $signupTotal = (int) $signups->total;

        return [
            'signups' => [
                'total'       => $signupTotal,
                'verified'    => (int) $signups->verified,
                'verify_rate' => $rate((int) $signups->verified, $signupTotal),
            ],
            'marketplace' => [
                'view_item_visitors'      => $step('view_item'),
                'add_to_cart_visitors'    => $step('add_to_cart'),
                'begin_checkout_visitors' => $step('begin_checkout'),
                'orders_placed'           => (int) $orders->placed,
                'orders_paid'             => $paidOrders,
                'orders_paid_nonzero'     => (int) $orders->paid_nonzero,
                'orders_pending'          => (int) $orders->pending,
                'orders_cancelled'        => (int) $orders->cancelled,
                'revenue'                 => $revenue,
                'rate_view_to_cart'       => $rate($step('add_to_cart'), $step('view_item')),
                'rate_cart_to_checkout'   => $rate($step('begin_checkout'), $step('add_to_cart')),
                'rate_checkout_to_paid'   => $rate($paidOrders, $step('begin_checkout')),
                'top_items'               => $topItems,
            ],
            'ai' => [
                'workspace_visitors' => $step('ai_workspace_view'),
                'runs'               => (int) $ai->runs,
                'completed'          => (int) $ai->completed,
                'failed'             => (int) $ai->failed,
                'error_rate'         => $rate((int) $ai->failed, (int) $ai->runs),
                'users'              => (int) $ai->users,
                'users_success'      => (int) $ai->users_success,
                'cost_usd'           => round((float) $ai->cost_usd, 4),
                'quota_reached'      => $step('ai_quota_reached', 'events'),
                'quota_reached_users'=> $step('ai_quota_reached'),
                'by_tool'            => $aiByTool,
            ],
            'subscription' => [
                'paywall_visitors'      => $step('paywall_view'),
                'subscribe_click_users' => $step('subscribe_click'),
                'new_paid'              => $newPaid,
                'cancelled_paid'        => $cancelledPaid,
                'active_paid_at_end'    => (int) ($activeAtEnd->subs ?? 0),
                'mrr_usd'               => round((float) ($activeAtEnd->mrr ?? 0), 2),
                'active_by_plan'        => $byPlan,
                'rate_paywall_to_click' => $rate($step('subscribe_click'), $step('paywall_view')),
                'rate_click_to_paid'    => $rate($newPaid, $step('subscribe_click')),
                'rate_ai_user_to_paid'  => $rate($newPaid, (int) $ai->users_success),
            ],
        ];
    }

    private function testEmail(string $column): string
    {
        return sprintf(self::TEST_EMAIL_SQL, $column, $column, $column);
    }
}
