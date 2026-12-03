<?php

namespace App\Console\Commands;

use App\Mail\WeeklyReportMail;
use App\Services\Analytics\FunnelReportService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * T-005: weekly business report. Scheduled Monday 08:00 (app timezone) for the previous week.
 *
 *   php artisan report:weekly --show               # print last week's report
 *   php artisan report:weekly --week=2026-12-01    # any day inside the wanted week
 *   php artisan report:weekly --send               # save + e-mail to WEEKLY_REPORT_TO
 */
class WeeklyReport extends Command
{
    protected $signature = 'report:weekly
        {--week= : Any date inside the week to report (default: last week)}
        {--send : E-mail the report to WEEKLY_REPORT_TO}
        {--to= : Override recipients (comma separated)}
        {--show : Print the report as JSON}';

    protected $description = 'Weekly business report: sign-ups, marketplace funnel, AI usage, subscriptions (T-005)';

    public function handle(FunnelReportService $service): int
    {
        $day = $this->option('week') ? Carbon::parse($this->option('week')) : now()->subWeek();
        $report = $service->week($day);

        $path = 'reports/weekly/'.$report['week'].'.json';
        Storage::disk('local')->put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info("Saved storage/app/{$path}");

        if ($this->option('show')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        $c = $report['current'];
        $this->table(['Chỉ số', 'Tuần '.$report['week']], [
            ['Đăng ký mới (đã xác minh)', $c['signups']['total'].' ('.$c['signups']['verified'].')'],
            ['Xem source game / giỏ / thanh toán', $c['marketplace']['view_item_visitors'].' / '.$c['marketplace']['add_to_cart_visitors'].' / '.$c['marketplace']['begin_checkout_visitors']],
            ['Đơn đã trả tiền (giá > 0)', $c['marketplace']['orders_paid'].' ('.$c['marketplace']['orders_paid_nonzero'].')'],
            ['Lượt AI (lỗi), user', $c['ai']['runs'].' ('.$c['ai']['failed'].'), '.$c['ai']['users']],
            ['Gói trả phí mới / đang chạy / MRR', $c['subscription']['new_paid'].' / '.$c['subscription']['active_paid_at_end'].' / $'.$c['subscription']['mrr_usd']],
        ]);

        if ($this->option('send') || $this->option('to')) {
            $to = array_values(array_filter(array_map('trim', explode(',', (string) ($this->option('to') ?: config('services.weekly_report.to'))))));
            if ($to === []) {
                $this->warn('WEEKLY_REPORT_TO is empty: report saved, not e-mailed.');

                return self::SUCCESS;
            }
            Mail::to($to)->send(new WeeklyReportMail($report));
            $this->info('E-mailed to '.implode(', ', $to));
        }

        return self::SUCCESS;
    }
}
