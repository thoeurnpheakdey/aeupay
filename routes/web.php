<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/login', 'auth.login')->name('login');
Route::view('/dashboard', 'dashboard')->name('dashboard');
Route::view('/payment-orders', 'admin.module', ['module' => 'payment-orders'])->name('payment-orders');
Route::view('/reports', 'admin.module', ['module' => 'reports'])->name('reports');
Route::view('/settings', 'admin.module', ['module' => 'settings'])->name('settings');
Route::view('/profile', 'profile')->name('profile');
