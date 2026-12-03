<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * T-103: show or set the display exchange rate (1 USD = N VND). Prices and PayPal stay in USD.
 *
 *   php artisan currency:rate            # show
 *   php artisan currency:rate 25400      # set 1 USD = 25.400 ₫
 */
class CurrencyRate extends Command
{
    protected $signature = 'currency:rate {rate? : VND per 1 USD} {--currency=VND}';

    protected $description = 'Show or set the display exchange rate from USD (T-103)';

    public function handle(): int
    {
        $code = strtoupper((string) $this->option('currency'));
        $currency = DB::table('currencies')->where('code', $code)->first();
        if (! $currency || $code === 'USD') {
            $this->error("Currency {$code} not found (or is the USD base).");

            return self::FAILURE;
        }

        $row = DB::table('currency_exchange_rates')->where('target_currency', $currency->id)->first();
        $rate = $this->argument('rate');

        if ($rate === null) {
            $this->line($row ? "1 USD = ".number_format((float) $row->rate, 0, ',', '.')." {$code} (cập nhật {$row->updated_at})" : "Chưa có tỷ giá cho {$code}.");

            return self::SUCCESS;
        }

        if (! is_numeric($rate) || (float) $rate <= 0 || ($code === 'VND' && ((float) $rate < 10000 || (float) $rate > 100000))) {
            $this->error('Tỷ giá không hợp lệ (VND: từ 10.000 đến 100.000 cho 1 USD).');

            return self::FAILURE;
        }

        DB::table('currency_exchange_rates')->updateOrInsert(
            ['target_currency' => $currency->id],
            ['rate' => (float) $rate, 'updated_at' => now(), 'created_at' => $row->created_at ?? now()],
        );

        $old = $row ? number_format((float) $row->rate, 0, ',', '.') : '-';
        $this->info("1 USD = ".number_format((float) $rate, 0, ',', '.')." {$code} (trước: {$old}). Giá VND trên web đổi ngay; PayPal vẫn thu USD.");

        return self::SUCCESS;
    }
}
