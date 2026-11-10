<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PaymentOrderController;
use App\Http\Controllers\Api\PaymentQrController;
use App\Http\Controllers\Api\PaymentTypeController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SettingController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/payment-orders/{payment_order}/qr', PaymentQrController::class)->middleware('throttle:60,1');

Route::middleware('jwt')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::apiResource('payment-orders', PaymentOrderController::class);
    Route::apiResource('payment-types', PaymentTypeController::class)->only(['index', 'store', 'update']);
    Route::get('/reports/summary', [ReportController::class, 'summary']);
    Route::get('/reports/student', [ReportController::class, 'student']);
    Route::get('/settings', [SettingController::class, 'index']);
    Route::put('/settings', [SettingController::class, 'update']);
});
