<?php

namespace App\Listeners\Analytics;

use App\Services\Analytics\Ga4MeasurementProtocol;

/**
 * T-005: server-side GA4 "purchase" when an order is paid (processing/completed).
 * Listens to checkout.order.save.after and sales.order.update-status.after. Sent once per order, only
 * for visitors who accepted analytics (see Ga4MeasurementProtocol). Paid orders themselves are counted
 * from the orders table in the weekly report.
 */
class TrackPaidOrder
{
    public function __construct(private Ga4MeasurementProtocol $ga) {}

    public function handle($order): void
    {
        if (! $order || ! in_array($order->status ?? null, ['processing', 'completed'], true)) {
            return;
        }

        $this->ga->send('order:'.$order->id, 'purchase', [
            'transaction_id' => (string) ($order->increment_id ?? $order->id),
            'value'          => (float) $order->grand_total,
            'currency'       => (string) ($order->order_currency_code ?: 'USD'),
            'items'          => collect($order->items ?? [])->map(fn ($i) => [
                'item_id'   => (string) $i->product_id,
                'item_name' => (string) $i->name,
                'price'     => (float) $i->price,
                'quantity'  => (int) $i->qty_ordered,
            ])->values()->all(),
        ]);
    }
}
