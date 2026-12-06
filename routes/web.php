<?php

use App\Http\Controllers\Admin\PageController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/login');

Route::get('/admin/login', [PageController::class, 'login'])->name('admin.login');
Route::get('/admin', [PageController::class, 'home'])->name('admin.home');
Route::get('/admin/buildings', [PageController::class, 'buildings'])->name('admin.buildings');
Route::get('/admin/buildings/create', [PageController::class, 'buildingCreate'])->name('admin.buildings.create');
Route::get('/admin/houses', [PageController::class, 'houses'])->name('admin.houses');
Route::get('/admin/houses/create', [PageController::class, 'houseCreate'])->name('admin.houses.create');
Route::get('/admin/vehicles', [PageController::class, 'vehicles'])->name('admin.vehicles');
Route::get('/admin/vehicles/create', [PageController::class, 'vehicleCreate'])->name('admin.vehicles.create');
Route::get('/admin/storefronts', [PageController::class, 'storefronts'])->name('admin.storefronts');
Route::get('/admin/storefronts/create', [PageController::class, 'storefrontCreate'])->name('admin.storefronts.create');
Route::get('/admin/fee-standards', [PageController::class, 'fees'])->name('admin.fees');
Route::get('/admin/fee-standards/create', [PageController::class, 'feeCreate'])->name('admin.fees.create');
Route::get('/admin/payment-orders', [PageController::class, 'paymentOrders'])->name('admin.payment-orders');
Route::get('/admin/payments', [PageController::class, 'payments'])->name('admin.payments');
Route::get('/admin/arrears', [PageController::class, 'arrears'])->name('admin.arrears');
Route::get('/admin/accounts', [PageController::class, 'accounts'])->name('admin.accounts');
Route::get('/admin/roles', [PageController::class, 'roles'])->name('admin.roles');
Route::get('/admin/operation-logs', [PageController::class, 'operationLogs'])->name('admin.operation-logs');
