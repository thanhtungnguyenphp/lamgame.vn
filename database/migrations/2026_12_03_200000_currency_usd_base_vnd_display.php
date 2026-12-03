<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * T-103 (owner chose option B, 03/12/2026): USD stays the base and the only checkout currency (prices, carts,
 * orders, PayPal, seller earnings). VND is display-only, converted with a fixed rate the owner updates
 * (php artisan currency:rate). PayPal does not support VND (DECIMALS_NOT_SUPPORTED).
 *
 * - VND: 0 decimals (it has no minor unit).
 * - Exchange rate USD -> VND (default 25,000).
 * - VND removed from the channel's selectable currencies, so a session (?currency=VND) can no longer create
 *   VND carts/orders. The VND currency row stays, for formatting and conversion.
 */
return new class extends Migration
{
    public function up(): void
    {
        $usd = DB::table('currencies')->where('code', 'USD')->value('id');
        $vnd = DB::table('currencies')->where('code', 'VND')->value('id');
        if (! $usd || ! $vnd) {
            return;
        }

        DB::table('currencies')->where('id', $vnd)->update(['decimal' => 0, 'updated_at' => now()]);

        if (! DB::table('currency_exchange_rates')->where('target_currency', $vnd)->exists()) {
            DB::table('currency_exchange_rates')->insert([
                'target_currency' => $vnd,
                'rate'            => 25000,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }

        foreach (DB::table('channels')->where('base_currency_id', $usd)->pluck('id') as $channelId) {
            DB::table('channel_currencies')->where('channel_id', $channelId)->where('currency_id', $vnd)->delete();
            DB::table('channel_currencies')->insertOrIgnore(['channel_id' => $channelId, 'currency_id' => $usd]);
        }
    }

    public function down(): void
    {
        $vnd = DB::table('currencies')->where('code', 'VND')->value('id');
        if (! $vnd) {
            return;
        }
        DB::table('currencies')->where('id', $vnd)->update(['decimal' => 2]);
        DB::table('currency_exchange_rates')->where('target_currency', $vnd)->delete();
        foreach (DB::table('channels')->pluck('id') as $channelId) {
            DB::table('channel_currencies')->insertOrIgnore(['channel_id' => $channelId, 'currency_id' => $vnd]);
        }
    }
};
