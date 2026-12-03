<?php

namespace App\Listeners\Analytics;

use App\Services\Analytics\FunnelTracker;

/**
 * T-005: "checkout.cart.add.after" (Webkul\Checkout\Cart::addProduct) -> funnel step add_to_cart.
 */
class TrackAddToCart
{
    public function __construct(private FunnelTracker $tracker) {}

    public function handle($cart): void
    {
        $item = $cart?->items?->sortByDesc('id')->first();

        $this->tracker->record('add_to_cart', request(), [
            'item_type' => 'product',
            'item_id'   => $item?->product_id,
            'props'     => ['cart_items' => $cart?->items_count],
        ]);
    }
}
