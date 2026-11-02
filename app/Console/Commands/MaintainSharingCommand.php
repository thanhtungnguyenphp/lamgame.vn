<?php

namespace App\Console\Commands;

use App\Jobs\ProcessSharingOutbox;
use App\Models\LotteryDraw;
use App\Models\LotterySchedule;
use App\Models\SharingOutboxEvent;
use App\Models\TicketShare;
use App\Services\Lottery\LotteryCheckService;
use App\Services\Sharing\SharingService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MaintainSharingCommand extends Command
{
    protected $signature = 'sharing:maintain {--region=} {--date=}';
    protected $description = 'Expire Lotto Live shares, check completed draws, and dispatch transactional outbox events.';

    public function handle(SharingService $sharing, LotteryCheckService $checker): int
    {
        TicketShare::whereIn('status', ['awaiting_registration', 'pending'])->where('expires_at', '<=', now())->chunkById(100, function ($shares) use ($sharing) {
            foreach ($shares as $share) DB::transaction(function () use ($share, $sharing) {
                $locked = TicketShare::whereKey($share->id)->lockForUpdate()->first();
                if ($locked) $sharing->expireIfNecessary($locked);
            });
        });

        $query = TicketShare::whereIn('status', ['pending', 'accepted']);
        if ($this->option('region')) $query->where('region', $this->option('region'));
        if ($this->option('date')) $query->whereDate('draw_date', $this->option('date'));
        $query->chunkById(100, function ($shares) use ($checker) {
            foreach ($shares as $share) $this->checkShare($share, $checker);
        });

        // Re-dispatch pending outbox events, but give up after a bounded number of
        // attempts so a permanently failing event is dead-lettered instead of
        // being retried (and re-pushed) forever.
        $maxAttempts = (int) config('sharing.outbox_max_attempts', 8);
        $pending = SharingOutboxEvent::where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('available_at')->orWhere('available_at', '<=', now()))
            ->limit(100)->get();

        $pending->where('attempts', '>=', $maxAttempts)
            ->each(fn ($event) => $event->update(['status' => 'failed']));

        $pending->where('attempts', '<', $maxAttempts)
            ->each(fn ($event) => ProcessSharingOutbox::dispatch($event->event_id));
        return self::SUCCESS;
    }

    private function checkShare(TicketShare $share, LotteryCheckService $checker): void
    {
        // Never conclude a result before the region's draw time for that day has
        // passed. xoso.com.vn publishes the result page progressively while the
        // live draw is ongoing, so a draw row can exist (and be flagged
        // "completed" by the scraper) with only partial prizes. Concluding here
        // would wrongly mark a still-winnable ticket as "lost".
        if (!$this->drawTimeHasPassed($share)) return;

        $draw = LotteryDraw::traditional()->forRegion($share->region)->forDate($share->draw_date->toDateString())->completed()->with('results')->first();
        if (!$draw || !$this->drawIsComplete($draw, $share)) return;

        $sourceHash = hash('sha256', $draw->results->map(fn ($result) => [$result->province_id, $result->prize_data])->sortBy(fn ($value) => $value[0])->values()->toJson());
        if ($share->result_final && hash_equals((string) $share->result_source_hash, $sourceHash)) return;

        DB::transaction(function () use ($share, $checker, $sourceHash) {
            $locked = TicketShare::whereKey($share->id)->lockForUpdate()->first();
            if (!$locked || ($locked->result_final && hash_equals((string) $locked->result_source_hash, $sourceHash))) return;
            if ($locked->result_final) {
                $locked->update(['result_status' => 'correction_pending', 'result_final' => false]);
            }
            $result = $checker->check([$locked->number], $locked->region, $locked->draw_date->toDateString(), $locked->province_code);
            $matches = collect($result['matches'])->map(fn ($match) => trim("{$match['province']} — {$match['prize_name']} ({$match['full_prize_number']})"))->values()->all();
            $locked->update([
                'result_status' => $matches ? 'won' : 'lost', 'result_final' => true,
                'matched_prizes' => $matches, 'result_version' => $locked->result_version + 1, 'result_source_hash' => $sourceHash,
            ]);
            foreach (array_filter([$locked->owner_uid, $locked->status === 'accepted' ? $locked->recipient_uid : null]) as $recipientUid) {
                SharingOutboxEvent::firstOrCreate(['dedup_key' => "{$locked->share_id}:share_result:{$locked->result_version}:{$recipientUid}"], [
                    'event_id' => 'evt_' . Str::lower(Str::random(24)), 'share_id' => $locked->share_id,
                    'recipient_uid' => $recipientUid, 'type' => 'share_result', 'result_version' => $locked->result_version,
                    'payload' => ['share_id' => $locked->share_id], 'status' => 'pending', 'available_at' => now(),
                ]);
            }
        });
    }

    private function drawIsComplete(LotteryDraw $draw, TicketShare $share): bool
    {
        if ($draw->results->isEmpty()) return false;

        // Every province scheduled for this weekday must have a result row, and
        // every result row must carry all prize tiers fully populated. The
        // scraper marks a draw "completed" as soon as it parses *any* prize rows,
        // so this guards against concluding against a half-published page.
        $expected = LotterySchedule::where('day_of_week', $share->draw_date->dayOfWeekIso)
            ->whereHas('province', fn ($q) => $q->where('region', $share->region))->count();

        if ($share->region !== 'mien-bac' && $draw->results->count() < $expected) return false;

        return $draw->results->every(fn ($result) => $this->prizeDataIsComplete($result->prize_data, $share->region));
    }

    /**
     * A traditional draw is only final when every prize tier for the region is
     * present and non-empty. Missing or empty tiers mean the live draw is still
     * being published.
     */
    private function prizeDataIsComplete($prizeData, string $region): bool
    {
        if (!is_array($prizeData)) return false;

        $requiredTiers = $region === 'mien-bac'
            ? ['giai_db', 'giai_1', 'giai_2', 'giai_3', 'giai_4', 'giai_5', 'giai_6', 'giai_7']
            : ['giai_db', 'giai_1', 'giai_2', 'giai_3', 'giai_4', 'giai_5', 'giai_6', 'giai_7', 'giai_8'];

        foreach ($requiredTiers as $tier) {
            if (empty($prizeData[$tier])) return false;
        }

        return true;
    }

    /**
     * True once the region's official draw time for the share's draw_date has
     * elapsed (plus a safety buffer). Draws are evaluated in Asia/Ho_Chi_Minh.
     */
    private function drawTimeHasPassed(TicketShare $share): bool
    {
        $time = config("lottery.draw_times.{$share->region}");
        if (!$time) return false;

        $bufferMinutes = (int) config('sharing.result_settle_minutes', 15);

        $drawMoment = CarbonImmutable::createFromFormat(
            'Y-m-d H:i',
            "{$share->draw_date->toDateString()} {$time}",
            'Asia/Ho_Chi_Minh'
        )->addMinutes($bufferMinutes);

        return now()->greaterThanOrEqualTo($drawMoment);
    }
}
