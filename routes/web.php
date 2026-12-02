<?php

use App\Http\Controllers\Admin\PageController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/login');

Route::get('/admin/login', [PageController::class, 'login'])->name('admin.login');
Route::get('/admin', [PageController::class, 'home'])->name('admin.home');
Route::get('/admin/buildings', [PageController::class, 'buildings'])->name('admin.buildings');
Route::get('/admin/fee-standards', [PageController::class, 'fees'])->name('admin.fees');
Route::get('/admin/bills', [PageController::class, 'bills'])->name('admin.bills');
Route::get('/admin/payments', [PageController::class, 'payments'])->name('admin.payments');
Route::get('/admin/arrears', [PageController::class, 'arrears'])->name('admin.arrears');
