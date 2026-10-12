<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Wallet configuration
    |--------------------------------------------------------------------------
    */

    'currency' => env('WALLET_CURRENCY', 'LYD'),

    /** Number of decimal places used for every wallet amount (matches the DB). */
    'scale' => 3,

    /** Fallback cap on how many cards a single batch may contain. The live
     *  value is read from the `wallet_max_batch_quantity` system setting. */
    'max_batch_quantity' => (int) env('WALLET_MAX_BATCH_QUANTITY', 1000),

    /** Suggested denominations shown in the dashboard (free entry still allowed). */
    'preset_amounts' => [5, 10, 20, 50, 100],

    /** Enforced length of a recharge card code. */
    'card_code_length' => 10,
];
