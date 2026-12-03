<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\AiManage\RespondsForManage;
use App\Http\Controllers\Controller;
use App\Services\Analytics\FunnelReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * T-005: business metrics for the owner's management app (X-Api-Key).
 */
class MetricsManageController extends Controller
{
    use RespondsForManage;

    public function __construct(private FunnelReportService $service) {}

    /**
     * GET /api/manage/metrics/weekly?week=YYYY-MM-DD&weeks=1..12
     * week: any day in the wanted week (default last week). weeks > 1 adds a trend of earlier weeks.
     */
    public function weekly(Request $request): JsonResponse
    {
        $f = $this->check($request->query(), [
            'week'  => ['nullable', 'date'],
            'weeks' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $day = isset($f['week']) ? Carbon::parse($f['week']) : now()->subWeek();
        $report = $this->service->week($day);

        $weeks = (int) ($f['weeks'] ?? 1);
        if ($weeks > 1) {
            $start = Carbon::parse($report['from']);
            $report['trend'] = collect(range($weeks - 1, 0))->map(function ($i) use ($start) {
                $from = $start->copy()->subWeeks($i);
                $m = $this->service->range($from, $from->copy()->addWeek());

                return [
                    'week'          => $from->isoFormat('GGGG-[W]WW'),
                    'signups'       => $m['signups']['total'],
                    'view_item'     => $m['marketplace']['view_item_visitors'],
                    'orders_paid'   => $m['marketplace']['orders_paid'],
                    'revenue'       => $m['marketplace']['revenue'],
                    'ai_runs'       => $m['ai']['runs'],
                    'ai_users'      => $m['ai']['users_success'],
                    'new_paid_subs' => $m['subscription']['new_paid'],
                    'mrr_usd'       => $m['subscription']['mrr_usd'],
                ];
            })->values();
        }

        return $this->ok($report);
    }
}
