<?php

/*
| T-103 (option B): prices are stored and charged in USD (base). Other currencies are display-only,
| converted with the rate in currency_exchange_rates (php artisan currency:rate).
*/
return [
    'base' => 'USD',

    // Display currency per site locale. USD = no conversion.
    'display' => [
        'vi' => 'VND',
        'en' => 'USD',
        'de' => 'USD',
    ],
];
