{{-- T-103: shown under the cart/checkout total. Orders and PayPal are in USD; VND is display-only. --}}
@php
    $vndRate = display_currency() !== 'USD' ? usd_to_display(1) : null;
@endphp
@if ($vndRate)
    <p class="lg-currency-note" style="margin:8px 0 0;font-size:12px;line-height:1.5;color:#6b7280">
        {{ __('lamgame.pricing.fx_note', ['rate' => number_format($vndRate, 0, ',', '.')]) }}
    </p>
@endif
