<?php
return [
    'models' => [
        'merchant' => env('RESTAURANTMERCHANT_MERCHANT_MODEL', \Modules\Commerce\Models\Merchant::class),
    ],
    'fields' => [
        'merchant' => [
            'name' => 'name',
            'display' => 'name',
        ],
    ],
    'features' => [],
];
