<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * T-003: remove customer accounts that never verified their e-mail.
 *
 * Safety rules:
 *  - dry run by default; --force is required to delete anything
 *  - an account is only deleted when no other table references it (every foreign key that points to
 *    customers, plus every column named customer_id), so orders, subscriptions, posts, etc. are safe
 *  - --force needs a database backup newer than 24 hours in storage/app/db-backups
 *  - the list of accounts is always written to storage/logs/prune-customers-<timestamp>.csv first
 *  - --bots-only keeps accounts that look like real people (only random lowercase names are removed)
 */
class PruneUnverifiedCustomers extends Command
{
    protected $signature = 'customers:prune-unverified
                            {--days=7 : Only accounts older than this many days}
                            {--bots-only : Only accounts whose first and last names are random lowercase strings}
                            {--force : Actually delete (default is a dry run)}';

    protected $description = 'Delete unverified customer accounts that have no related data (dry run unless --force)';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $candidates = DB::table('customers')
            ->where('is_verified', 0)
            ->where('status', 0)
            ->where('created_at', '<', $cutoff)
            ->orderBy('id')
            ->get(['id', 'first_name', 'last_name', 'email', 'created_at']);

        $referenced = $this->referencedIds($candidates->pluck('id')->all());
        $deletable = $candidates->reject(fn ($c) => isset($referenced[$c->id]))->values();

        $isBotName = fn ($c) => preg_match('/^[a-z]{8,}$/', (string) $c->first_name) && preg_match('/^[a-z]{8,}$/', (string) $c->last_name);
        $randomNames = $deletable->filter($isBotName)->count();

        if ($this->option('bots-only')) {
            $deletable = $deletable->filter($isBotName)->values();
            $this->line('  --bots-only: limited to accounts with random-looking names');
        }

        $this->info('Unverified accounts older than '.$days.' days: '.$candidates->count());
        $this->line('  kept because other tables reference them: '.count($referenced));
        $this->line('  deletable: '.$deletable->count().' (random-looking names: '.$randomNames.')');

        $byDomain = $deletable->groupBy(fn ($c) => substr(strrchr((string) $c->email, '@') ?: '@?', 1))
            ->map->count()->sortDesc()->take(8);
        foreach ($byDomain as $domain => $n) {
            $this->line("    {$domain}: {$n}");
        }

        $file = storage_path('logs/prune-customers-'.now()->format('Ymd-His').'.csv');
        $this->writeCsv($file, $deletable);
        $this->line('  list written to '.$file);

        if (! $this->option('force')) {
            $this->warn('Dry run. Nothing was deleted. Review the list, then run again with --force.');

            return self::SUCCESS;
        }

        if (! $this->hasRecentBackup()) {
            $this->error('No database backup newer than 24 hours in storage/app/db-backups. Run scripts/backup-db.sh first.');

            return self::FAILURE;
        }

        $deleted = 0;
        foreach ($deletable->pluck('id')->chunk(200) as $chunk) {
            $deleted += DB::table('customers')
                ->whereIn('id', $chunk->all())
                ->where('is_verified', 0)
                ->where('status', 0)
                ->delete();
        }

        $this->info("Deleted {$deleted} accounts.");

        return self::SUCCESS;
    }

    /**
     * Ids from $ids that are referenced by any other table.
     *
     * @return array<int, true>
     */
    private function referencedIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $columns = collect(DB::select(
            "SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'customers'"
        ))->merge(DB::select(
            "SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'customer_id' AND TABLE_NAME <> 'customers'"
        ))->unique(fn ($r) => $r->t.'.'.$r->c);

        $found = [];
        foreach ($columns as $col) {
            foreach (array_chunk($ids, 1000) as $chunk) {
                foreach (DB::table($col->t)->whereIn($col->c, $chunk)->distinct()->pluck($col->c) as $id) {
                    $found[(int) $id] = true;
                }
            }
        }

        return $found;
    }

    private function writeCsv(string $file, $rows): void
    {
        $fh = fopen($file, 'w');
        fputcsv($fh, ['id', 'created_at', 'first_name', 'last_name', 'email']);
        foreach ($rows as $r) {
            fputcsv($fh, [$r->id, $r->created_at, $r->first_name, $r->last_name, $r->email]);
        }
        fclose($fh);
        @chmod($file, 0640);
    }

    private function hasRecentBackup(): bool
    {
        foreach (glob(storage_path('app/db-backups/*.sql.gz')) ?: [] as $f) {
            if (filemtime($f) > now()->subDay()->timestamp) {
                return true;
            }
        }

        return false;
    }
}
