<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PaymentOrderController;
use App\Http\Controllers\Api\PaymentQrController;
use App\Http\Controllers\Api\PaymentTypeController;
use App\Http\Controllers\Api\PayWayController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\GatewayClientController;
use App\Http\Controllers\Api\PrivatePaymentController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/payment-orders/{payment_order}/qr', PaymentQrController::class)->middleware('throttle:60,1');
Route::post('/payway/webhook', [PayWayController::class, 'webhook'])->middleware('throttle:120,1');
Route::get('/profile/photo/{user}', [ProfileController::class, 'photo'])->middleware('throttle:120,1');

Route::prefix('gateway')->middleware(['gateway.client', 'throttle:120,1'])->group(function () {
    Route::post('/payment-orders', [PrivatePaymentController::class, 'store']);
    Route::get('/payment-orders/{payment_order}', [PrivatePaymentController::class, 'show']);
});

Route::middleware('jwt')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/profile', [ProfileController::class, 'update']);
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto']);
    Route::apiResource('payment-orders', PaymentOrderController::class);
    Route::post('/payment-orders/{payment_order}/payway', [PayWayController::class, 'create']);
    Route::get('/payment-orders/{payment_order}/payway/status', [PayWayController::class, 'status']);
    Route::apiResource('payment-types', PaymentTypeController::class)->only(['index', 'store', 'update']);
    Route::get('/reports/summary', [ReportController::class, 'summary']);
    Route::get('/reports/student', [ReportController::class, 'student']);
    Route::get('/settings', [SettingController::class, 'index']);
    Route::put('/settings', [SettingController::class, 'update']);
    Route::apiResource('gateway-clients', GatewayClientController::class)->only(['index', 'store', 'update']);
    Route::post('/gateway-clients/{gateway_client}/rotate-key', [GatewayClientController::class, 'rotate']);
});
