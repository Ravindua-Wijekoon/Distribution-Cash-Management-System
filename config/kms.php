<?php

return [
    /*
    |--------------------------------------------------------------------------
    | System Owner (fixed constant)
    |--------------------------------------------------------------------------
    | K.M.S. DISTRIBUTORS is the single system owner. It is never selected in
    | any workflow — it is a constant displayed across the app.
    */
    'owner' => [
        'name' => env('KMS_OWNER_NAME', 'K.M.S. DISTRIBUTORS'),
        'short' => env('KMS_OWNER_SHORT', 'K.M.S.'),
        'address' => env('KMS_OWNER_ADDRESS', 'Hillview, Udukawa, Denipitiya'),
        'phones' => ['071 7763915', '077 3621102', '071 6681023'],
        'email' => env('KMS_OWNER_EMAIL', 'kmsdistributors357@gmail.com'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Currency / locale
    |--------------------------------------------------------------------------
    */
    'currency' => [
        'code' => env('KMS_CURRENCY', 'LKR'),
        'symbol' => env('KMS_CURRENCY_SYMBOL', 'Rs.'),
        'decimals' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Import matching thresholds (tunable per spec 8.2)
    |--------------------------------------------------------------------------
    | Fuzzy similarity percentage bands controlling auto-match vs review vs new.
    */
    'matching' => [
        'high_threshold' => (int) env('KMS_MATCH_HIGH', 92),   // >= => auto-match
        'mid_threshold' => (int) env('KMS_MATCH_MID', 75),     // 75..92 => needs review
        'guard_floor' => (int) env('KMS_MATCH_GUARD', 60),     // warn before creating a new shop if a look-alike scores >= this
        'max_suggestions' => 3,
    ],
];
