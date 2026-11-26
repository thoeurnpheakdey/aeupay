<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PaymentLinkController;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/login', 'auth.login')->name('login');
Route::view('/dashboard', 'dashboard')->name('dashboard');
Route::view('/payment-orders', 'admin.module', ['module' => 'payment-orders'])->name('payment-orders');
Route::view('/reports', 'admin.module', ['module' => 'reports'])->name('reports');
Route::view('/settings', 'admin.module', ['module' => 'settings'])->name('settings');
Route::view('/profile', 'profile')->name('profile');
Route::get('/pay/{payment_order}', [CheckoutController::class, 'show'])->name('checkout.show');
Route::get('/pay/{payment_order}/qr', [CheckoutController::class, 'qr'])->name('checkout.qr');
Route::get('/pay/{payment_order}/status', [CheckoutController::class, 'status'])->name('checkout.status');
Route::get('/connect/{client}/pay', PaymentLinkController::class)->middleware('throttle:60,1')->name('payment-link');
