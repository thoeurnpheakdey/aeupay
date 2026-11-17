<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentOrderRequest;
use App\Models\GatewaySetting;
use App\Models\PaymentOrder;
use App\Services\PayWayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        PaymentOrder::where('status', 'pending')->where('expires_at', '<=', now())->update(['status' => 'expired']);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'student_id' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:'.implode(',', PaymentOrder::STATUSES)],
            'payment_type' => ['nullable', 'exists:payment_types,code'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);

        return response()->json(PaymentOrder::query()->filter($filters)->latest()->paginate($filters['per_page'] ?? 15));
    }

    public function store(PaymentOrderRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;
        if (! isset($data['expires_at'])) {
            $minutes = (int) (GatewaySetting::where('key', 'payment_expiration_minutes')->first()?->value
                ?: config('services.payway.expiration_minutes', 5));
            $data['expires_at'] = now()->addMinutes(max(1, $minutes));
        }
        $order = PaymentOrder::create($data);
        if ($order->khqr_text) {
            $qrUrl = $request->getSchemeAndHttpHost().rtrim($request->getBaseUrl(), '/').'/api/payment-orders/'.$order->payment_order_id.'/qr';
            $order->update(['qr_photo_url' => $qrUrl, 'qr_code_url' => $qrUrl]);
        }

        return response()->json($order->fresh(), 201);
    }

    public function show(PaymentOrder $paymentOrder): JsonResponse
    {
        return response()->json($paymentOrder);
    }

    public function update(PaymentOrderRequest $request, PaymentOrder $paymentOrder, PayWayService $payWay): JsonResponse
    {
        $data = $request->validated();
        if (($data['status'] ?? null) === 'success' && ! $paymentOrder->paid_at) {
            $data['paid_at'] = now();
        }
        $paymentOrder->update($data);
        if (array_key_exists('khqr_text', $data) && $paymentOrder->khqr_text) {
            $qrUrl = $request->getSchemeAndHttpHost().rtrim($request->getBaseUrl(), '/').'/api/payment-orders/'.$paymentOrder->payment_order_id.'/qr';
            $paymentOrder->update(['qr_photo_url' => $qrUrl, 'qr_code_url' => $qrUrl]);
        }
        if (($data['status'] ?? null) === 'success' && $paymentOrder->gateway_client_id) {
            $payWay->notifyClient($paymentOrder->fresh());
        }

        return response()->json($paymentOrder->fresh());
    }

    public function destroy(PaymentOrder $paymentOrder): JsonResponse
    {
        if ($paymentOrder->status === 'success') {
            return response()->json(['message' => 'A successful payment cannot be cancelled.'], 422);
        }

        $paymentOrder->update(['status' => 'cancelled']);
        $paymentOrder->delete();

        return response()->json(['message' => 'Payment order cancelled.']);
    }
}
