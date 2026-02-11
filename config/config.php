<?php

return [
    'name' => 'RestaurantMerchant',

    /*
    |--------------------------------------------------------------------------
    | 后台配置
    |--------------------------------------------------------------------------
    */
    'backend' => [
        'app_title' => '餐饮管理中心',
        'logo' => null,
        'path' => '/restaurant-merchant',
        'api_prefix' => 'api/restaurant-merchant',
        'guard' => 'restaurant-merchant',
        'model' => \Modules\RestaurantMerchant\Models\RestaurantMerchantUser::class,
        'table' => 'restaurant_merchant_users',
    ],
];
