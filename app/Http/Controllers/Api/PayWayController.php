<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GatewaySetting;
use App\Models\PaymentOrder;
use App\Services\PayWayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PayWayController extends Controller
{
    public function create(PaymentOrder $paymentOrder, PayWayService $payWay): JsonResponse
    {
        abort_if($paymentOrder->status === 'success', 422, 'This order is already paid.');
        abort_if($paymentOrder->status === 'cancelled', 422, 'This order is cancelled.');

        try {
            return response()->json($payWay->createCheckout($paymentOrder));
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json(['message' => $exception->getMessage()], 502);
        }
    }

    public function status(PaymentOrder $paymentOrder, PayWayService $payWay): JsonResponse
    {
        try {
            return response()->json($payWay->check($paymentOrder));
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json(['message' => 'Unable to verify PayWay payment.'], 502);
        }
    }

    public function webhook(Request $request, PayWayService $payWay): JsonResponse
    {
        $secret = GatewaySetting::where('key', 'aba_webhook_secret')->first()?->value;
        $signature = preg_replace('/^sha512=/i', '', (string) ($request->header('X-PayWay-Signature') ?: $request->header('X-Signature')));
        if (! $secret || ! $signature || ! hash_equals(hash_hmac('sha512', $request->getContent(), $secret), $signature)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 401);
        }

        $transaction = data_get($request->json()->all(), 'data.tran_id') ?? $request->json('tran_id');
        $order = PaymentOrder::where('provider_reference', $transaction)->first();
        if (! $order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        try {
            return response()->json($payWay->check($order));
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json(['message' => 'Payment verification failed.'], 422);
        }
    }
}
