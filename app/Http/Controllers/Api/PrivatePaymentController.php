<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentOrder;
use App\Models\User;
use App\Services\PayWayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class PrivatePaymentController extends Controller
{
    public function store(Request $request, PayWayService $payWay): JsonResponse
    {
        $client = $request->attributes->get('gateway_client');
        $data = $request->validate([
            'external_order_id' => ['required', 'string', 'max:255'],
            'student_id' => ['required', 'string', 'max:255'],
            'payment_type' => ['required', 'exists:payment_types,code'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['nullable', 'in:USD,KHR'],
            'description' => ['nullable', 'string', 'max:2000'],
            'callback_url' => ['nullable', 'url:https', 'max:2048'],
            'success_url' => ['nullable', 'url:https', 'max:2048'],
            'cancel_url' => ['nullable', 'url:https', 'max:2048'],
        ]);
        $existing = PaymentOrder::where('gateway_client_id', $client->id)->where('external_order_id', $data['external_order_id'])->first();
        if ($existing) return response()->json($this->payload($existing, $existing->checkout_access_token));

        $ownerId = User::query()->value('id');
        if (! $ownerId) return response()->json(['message' => 'Create an administrator account before accepting gateway orders.'], 503);

        $token = Str::random(64);
        $order = PaymentOrder::create(array_merge($data, [
            'gateway_client_id' => $client->id, 'checkout_token_hash' => hash('sha256', $token), 'checkout_access_token' => $token,
            'currency' => $data['currency'] ?? 'USD', 'created_by' => $ownerId,
            'callback_url' => $data['callback_url'] ?? $client->callback_url,
            'success_url' => $data['success_url'] ?? $client->success_url,
            'cancel_url' => $data['cancel_url'] ?? $client->cancel_url,
            'expires_at' => now()->addMinutes((int) config('services.payway.expiration_minutes', 5)),
        ]));
        try { $payWay->createCheckout($order); } catch (RuntimeException $e) { report($e); return response()->json(['message' => $e->getMessage()], 502); }
        return response()->json($this->payload($order->fresh(), $token), 201);
    }

    public function show(Request $request, PaymentOrder $paymentOrder): JsonResponse
    {
        abort_unless($paymentOrder->gateway_client_id === $request->attributes->get('gateway_client')->id, 404);
        return response()->json($this->payload($paymentOrder, null));
    }

    private function payload(PaymentOrder $order, ?string $token): array
    {
        $result = ['payment_order_id' => $order->payment_order_id, 'external_order_id' => $order->external_order_id, 'status' => $order->status, 'amount' => $order->amount, 'currency' => $order->currency, 'expires_at' => $order->expires_at?->toIso8601String()];
        if ($token) $result += [
            'checkout_url' => url('/pay/'.$order->payment_order_id).'?token='.urlencode($token),
            'qr_url' => url('/pay/'.$order->payment_order_id.'/qr').'?token='.urlencode($token),
        ];
        return $result;
    }
}
