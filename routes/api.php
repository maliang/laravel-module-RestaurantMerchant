<?php

use Illuminate\Support\Facades\Route;

$config = config('restaurantmerchant');
$path = $config['backend']['path'] ?? '/restaurant-merchant';
$prefix = $config['backend']['api_prefix'] ?? 'api/restaurant-merchant';
$guard = $config['backend']['guard'] ?? 'restaurant-merchant';

// 前端入口路由（处理 SPA 路由）
Route::get($path . '/{any?}', [\Modules\RestaurantMerchant\Http\Controllers\AuthController::class, 'entry'])->where('any', '.*');

Route::prefix($prefix)->group(function () use ($guard) {
    // 公开路由（无需认证）
    Route::post('auth/login', [\Modules\RestaurantMerchant\Http\Controllers\AuthController::class, 'login']);
    Route::get('auth/config', [\Modules\RestaurantMerchant\Http\Controllers\AuthController::class, 'config']);

    // 需要认证的路由
    Route::middleware(["auth:{$guard}"])->group(function () {
        // 认证相关
        Route::prefix('auth')->group(function () {
            Route::post('logout', [\Modules\RestaurantMerchant\Http\Controllers\AuthController::class, 'logout']);
            Route::post('refresh', [\Modules\RestaurantMerchant\Http\Controllers\AuthController::class, 'refresh']);
            Route::get('user', [\Modules\RestaurantMerchant\Http\Controllers\AuthController::class, 'user']);
        });

        // 菜单管理
        Route::resource('menus', \Modules\RestaurantMerchant\Http\Controllers\MenuController::class)
            ->parameters(['menus' => 'id'])
            ->except(['create', 'edit']);

        // 角色管理
        Route::resource('roles', \Modules\RestaurantMerchant\Http\Controllers\RoleController::class)
            ->parameters(['roles' => 'id'])
            ->except(['create', 'edit']);

        // 权限管理
        Route::resource('permissions', \Modules\RestaurantMerchant\Http\Controllers\PermissionController::class)
            ->parameters(['permissions' => 'id'])
            ->except(['create', 'edit']);

        // 员工管理
        Route::resource('users', \Modules\RestaurantMerchant\Http\Controllers\UserController::class)
            ->parameters(['users' => 'id'])
            ->except(['create', 'edit']);

        // 餐厅管理
        Route::get('restaurant/info', [\Modules\RestaurantMerchant\Http\Controllers\RestaurantController::class, 'info']);
        Route::put('restaurant/info', [\Modules\RestaurantMerchant\Http\Controllers\RestaurantController::class, 'updateInfo']);
        Route::resource('restaurants', \Modules\RestaurantMerchant\Http\Controllers\RestaurantController::class)
            ->parameters(['restaurants' => 'id'])
            ->except(['create', 'edit']);

        // 菜品分类管理
        Route::resource('dish-categories', \Modules\RestaurantMerchant\Http\Controllers\DishCategoryController::class)
            ->parameters(['dish-categories' => 'id'])
            ->except(['create', 'edit']);

        // 菜品管理
        Route::resource('dishes', \Modules\RestaurantMerchant\Http\Controllers\DishController::class)
            ->parameters(['dishes' => 'id'])
            ->except(['create', 'edit']);

        // 订单管理
        Route::resource('orders', \Modules\RestaurantMerchant\Http\Controllers\OrderController::class)
            ->parameters(['orders' => 'id'])
            ->only(['index', 'show', 'update']);
        Route::post('orders/{id}/accept', [\Modules\RestaurantMerchant\Http\Controllers\OrderController::class, 'accept']);
        Route::post('orders/{id}/ready', [\Modules\RestaurantMerchant\Http\Controllers\OrderController::class, 'ready']);
        Route::post('orders/{id}/complete', [\Modules\RestaurantMerchant\Http\Controllers\OrderController::class, 'complete']);

        // 结算管理
        Route::resource('settlements', \Modules\RestaurantMerchant\Http\Controllers\SettlementController::class)
            ->parameters(['settlements' => 'id'])
            ->only(['index', 'show']);
        Route::post('settlements/{id}/confirm', [\Modules\RestaurantMerchant\Http\Controllers\SettlementController::class, 'confirm']);
    });
});
