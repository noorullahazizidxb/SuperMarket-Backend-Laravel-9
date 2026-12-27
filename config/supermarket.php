<?php

return [
    // Products with fewer units than this are reported as low on stock.
    'low_stock_threshold' => (int) env('LOW_STOCK_THRESHOLD', 10),

    'currency' => env('CURRENCY_LABEL', 'AFN'),

    'store_name' => env('STORE_NAME', 'Rizq Halal Super Market'),

    // EAN-13 prefix from the GS1 "restricted circulation" range (in-store numbers).
    'barcode_prefix' => '20',

    'token_lifetime_minutes' => (int) env('TOKEN_LIFETIME_MINUTES', 720),
];
