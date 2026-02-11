<?php

use Illuminate\Support\Facades\Route;

$config = config('ondemandmerchant');
$path = $config['backend']['path'] ?? '/ondemand-merchant';
$prefix = $config['backend']['api_prefix'] ?? 'api/ondemand-merchant';
$guard = $config['backend']['guard'] ?? 'ondemand-merchant';

// 前端入口路由（处理 SPA 路由）
Route::get($path . '/{any?}', [\Modules\OnDemandMerchant\Http\Controllers\AuthController::class, 'entry'])->where('any', '.*');

Route::prefix($prefix)->group(function () use ($guard) {
    // 公开路由（无需认证）
    Route::post('auth/login', [\Modules\OnDemandMerchant\Http\Controllers\AuthController::class, 'login']);
    Route::get('auth/config', [\Modules\OnDemandMerchant\Http\Controllers\AuthController::class, 'config']);

    // 需要认证的路由
    Route::middleware(["auth:{$guard}"])->group(function () {
        // 认证相关
        Route::prefix('auth')->group(function () {
            Route::post('logout', [\Modules\OnDemandMerchant\Http\Controllers\AuthController::class, 'logout']);
            Route::post('refresh', [\Modules\OnDemandMerchant\Http\Controllers\AuthController::class, 'refresh']);
            Route::get('user', [\Modules\OnDemandMerchant\Http\Controllers\AuthController::class, 'user']);
        });

        // 菜单管理
        Route::resource('menus', \Modules\OnDemandMerchant\Http\Controllers\MenuController::class)
            ->parameters(['menus' => 'id'])
            ->except(['create', 'edit']);

        // 角色管理
        Route::resource('roles', \Modules\OnDemandMerchant\Http\Controllers\RoleController::class)
            ->parameters(['roles' => 'id'])
            ->except(['create', 'edit']);

        // 权限管理
        Route::resource('permissions', \Modules\OnDemandMerchant\Http\Controllers\PermissionController::class)
            ->parameters(['permissions' => 'id'])
            ->except(['create', 'edit']);

        // 管理员管理
        Route::resource('users', \Modules\OnDemandMerchant\Http\Controllers\UserController::class)
            ->parameters(['users' => 'id'])
            ->except(['create', 'edit']);

        // 技师管理
        Route::resource('providers', \Modules\OnDemandMerchant\Http\Controllers\ProviderController::class)
            ->parameters(['providers' => 'id'])
            ->except(['create', 'edit']);

        // 服务项目管理
        Route::resource('items', \Modules\OnDemandMerchant\Http\Controllers\ItemController::class)
            ->parameters(['items' => 'id'])
            ->except(['create', 'edit']);

        // 排班管理
        Route::resource('schedules', \Modules\OnDemandMerchant\Http\Controllers\ScheduleController::class)
            ->parameters(['schedules' => 'id'])
            ->except(['create', 'edit']);

        // 订单管理
        Route::resource('orders', \Modules\OnDemandMerchant\Http\Controllers\OrderController::class)
            ->parameters(['orders' => 'id'])
            ->only(['index', 'show']);
        Route::post('orders/{id}/accept', [\Modules\OnDemandMerchant\Http\Controllers\OrderController::class, 'accept']);
        Route::post('orders/{id}/assign', [\Modules\OnDemandMerchant\Http\Controllers\OrderController::class, 'assign']);
        Route::post('orders/{id}/complete', [\Modules\OnDemandMerchant\Http\Controllers\OrderController::class, 'complete']);

        // 结算管理
        Route::resource('settlements', \Modules\OnDemandMerchant\Http\Controllers\SettlementController::class)
            ->parameters(['settlements' => 'id'])
            ->only(['index', 'show']);
        Route::post('settlements/{id}/confirm', [\Modules\OnDemandMerchant\Http\Controllers\SettlementController::class, 'confirm']);
    });
});
