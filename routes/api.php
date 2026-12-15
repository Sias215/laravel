<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ArrearsController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BuildingController;
use App\Http\Controllers\Admin\FeeStandardController;
use App\Http\Controllers\Admin\HouseController;
use App\Http\Controllers\Admin\OperationLogController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PaymentOrderController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\StorefrontController;
use App\Http\Controllers\Admin\VehicleController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

/*
git pull
php artisan route:clear
php artisan view:clear
php artisan config:clear
 * */

Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(['admin.jwt', 'admin.permission', 'admin.audit'])->group(function () {
    Route::get('/admin/me', [AuthController::class, 'me']);
    Route::post('/admin/logout', [AuthController::class, 'logout']);

    Route::get('admin/permissions', [RoleController::class, 'permissions']);
    Route::apiResource('admin/roles', RoleController::class)
        ->missing(fn () => ApiResponse::error('角色不存在', 404));
    Route::patch('admin/accounts/{account}/password', [AccountController::class, 'password'])
        ->missing(fn () => ApiResponse::error('账户不存在', 404));
    Route::apiResource('admin/accounts', AccountController::class)
        ->parameters(['accounts' => 'account'])
        ->missing(fn () => ApiResponse::error('账户不存在', 404));
    Route::get('admin/operation-logs', [OperationLogController::class, 'index']);

    Route::apiResource('admin/buildings', BuildingController::class);
    Route::get('admin/houses/units', [HouseController::class, 'units']);
    Route::get('admin/houses/import-template', [HouseController::class, 'template']);
    Route::get('admin/houses/export', [HouseController::class, 'export']);
    Route::post('admin/houses/import', [HouseController::class, 'import']);
    Route::apiResource('admin/houses', HouseController::class);
    Route::get('admin/vehicles/import-template', [VehicleController::class, 'template']);
    Route::post('admin/vehicles/import', [VehicleController::class, 'import']);
    Route::apiResource('admin/vehicles', VehicleController::class);
    Route::get('admin/storefronts/import-template', [StorefrontController::class, 'template']);
    Route::post('admin/storefronts/import', [StorefrontController::class, 'import']);
    Route::apiResource('admin/storefronts', StorefrontController::class);
    Route::apiResource('admin/fee-standards', FeeStandardController::class)
        ->missing(fn () => ApiResponse::error('收费标准不存在', 404));

    Route::get('admin/bills/arrears', [ArrearsController::class, 'index']);
    Route::get('admin/bills/arrears/export', [ArrearsController::class, 'export']);
    Route::get('admin/payment-orders/unpaid', [PaymentOrderController::class, 'unpaid']);
    Route::get('admin/payment-orders/quote', [PaymentOrderController::class, 'quote']);
    Route::get('admin/payment-orders/summary', [PaymentOrderController::class, 'summary']);
    Route::get('admin/payment-orders/export', [PaymentOrderController::class, 'export']);
    Route::post('admin/payment-orders/{payment}/print', [PaymentOrderController::class, 'printReceipt'])
        ->missing(fn () => ApiResponse::error('缴费记录不存在', 404));
    Route::delete('admin/payment-orders/{payment}', [PaymentOrderController::class, 'destroy'])
        ->missing(fn () => ApiResponse::error('缴费记录不存在', 404));
    Route::get('admin/payment-orders', [PaymentOrderController::class, 'index']);

    Route::post('admin/payments', [PaymentController::class, 'store']);
    Route::get('admin/payments/{payment}/receipt', [PaymentController::class, 'receipt'])
        ->name('admin.payments.receipt')
        ->missing(fn () => ApiResponse::error('缴费记录不存在', 404));
});
