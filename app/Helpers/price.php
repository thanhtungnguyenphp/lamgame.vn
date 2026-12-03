<?php

if (! function_exists('format_usd')) {
    /**
     * Format một số tiền thành chuỗi USD hiển thị, ví dụ: 19.99 -> "$19.99".
     * Dùng xuyên suốt frontend để hiển thị giá đồng nhất bằng USD.
     */
    function format_usd($amount): string
    {
        return '$' . number_format((float) $amount, 2, '.', ',');
    }
}

if (! function_exists('display_currency')) {
    /**
     * T-103: display currency for the current site locale (config/pricing.php). Prices are stored and charged
     * in USD; other currencies are for display only.
     */
    function display_currency(): string
    {
        return (string) (config('pricing.display.' . app()->getLocale()) ?: config('pricing.base', 'USD'));
    }
}

if (! function_exists('usd_to_display')) {
    /**
     * T-103: convert a USD amount to the display currency (null when no exchange rate is configured).
     */
    function usd_to_display($usd, ?string $currency = null): ?float
    {
        $currency ??= display_currency();
        if ($currency === 'USD') {
            return (float) $usd;
        }

        static $rates = [];
        if (! array_key_exists($currency, $rates)) {
            $rates[$currency] = \Illuminate\Support\Facades\DB::table('currency_exchange_rates as r')
                ->join('currencies as c', 'c.id', '=', 'r.target_currency')
                ->where('c.code', $currency)
                ->value('r.rate');
        }

        return $rates[$currency] ? (float) $usd * (float) $rates[$currency] : null;
    }
}

if (! function_exists('format_price')) {
    /**
     * T-103: price for display in the visitor's currency. vi -> "249.750 ₫", en/de -> "$9.99".
     * Falls back to USD when the rate is missing.
     */
    function format_price($usd): string
    {
        $currency = display_currency();
        $amount = usd_to_display($usd, $currency);

        if ($currency === 'USD' || $amount === null) {
            return format_usd($usd);
        }

        return core()->formatPrice(round($amount), $currency);
    }
}

if (! function_exists('format_price_charged')) {
    /**
     * T-103: the amount actually charged (USD), shown next to a converted price; null when the display currency
     * is already USD. Example: "$9.99".
     */
    function format_price_charged($usd): ?string
    {
        $currency = display_currency();

        return $currency === 'USD' || usd_to_display($usd, $currency) === null ? null : format_usd($usd);
    }
}
