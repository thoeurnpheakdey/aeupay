<?php

namespace App\Http\Controllers;

use App\Models\GatewayClient;
use App\Models\PaymentOrder;
use App\Models\PaymentType;
use App\Models\User;
use App\Services\PayWayService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentLinkController extends Controller
{
    private const SIGNED_FIELDS = [
        'external_order_id', 'student_id', 'payment_type', 'amount', 'currency', 'description', 'expires',
    ];

    public function __invoke(Request $request, string $client, PayWayService $payWay)
    {
        $gatewayClient = GatewayClient::where('code', $client)->where('is_active', true)->firstOrFail();
        $data = $request->validate([
            'external_order_id' => ['required', 'string', 'max:255'],
            'student_id' => ['required', 'string', 'max:255'],
            'payment_type' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'in:USD,KHR'],
            'description' => ['nullable', 'string', 'max:2000'],
            'expires' => ['required', 'integer'],
            'signature' => ['required', 'string', 'size:128'],
        ]);
        abort_unless(PaymentType::where('code', $data['payment_type'])->where('is_active', true)->exists(), 422, 'Payment type is unavailable.');
        abort_unless($data['expires'] >= time() && $data['expires'] <= time() + 900, 403, 'Payment link is expired or has an invalid lifetime.');
        abort_unless(hash_equals($this->signature($request, $gatewayClient), strtolower($data['signature'])), 403, 'Invalid payment link signature.');

        $order = PaymentOrder::where('gateway_client_id', $gatewayClient->id)
            ->where('external_order_id', $data['external_order_id'])->first();
        if (! $order) {
            $ownerId = User::query()->value('id');
            abort_unless($ownerId, 503, 'Create an administrator account before accepting gateway orders.');
            $token = Str::random(64);
            $order = PaymentOrder::create([
                'gateway_client_id' => $gatewayClient->id,
                'external_order_id' => $data['external_order_id'],
                'checkout_token_hash' => hash('sha256', $token),
                'checkout_access_token' => $token,
                'student_id' => $data['student_id'],
                'payment_type' => $data['payment_type'],
                'amount' => $data['amount'],
                'currency' => $data['currency'],
                'description' => $data['description'] ?? null,
                'created_by' => $ownerId,
                'callback_url' => $gatewayClient->callback_url,
                'success_url' => $gatewayClient->success_url,
                'cancel_url' => $gatewayClient->cancel_url,
                'expires_at' => now()->addMinutes((int) config('services.payway.expiration_minutes', 5)),
            ]);
            try {
                $payWay->createCheckout($order);
            } catch (RuntimeException $e) {
                report($e);
                abort(502, $e->getMessage());
            }
        }

        if (! $order->checkout_access_token) {
            $token = Str::random(64);
            $order->update(['checkout_token_hash' => hash('sha256', $token), 'checkout_access_token' => $token]);
        }

        return redirect()->route('checkout.show', [
            'payment_order' => $order,
            'token' => $order->checkout_access_token,
        ]);
    }

    private function signature(Request $request, GatewayClient $client): string
    {
        $payload = [];
        foreach (self::SIGNED_FIELDS as $field) {
            $payload[$field] = (string) $request->input($field, '');
        }

        return hash_hmac('sha512', http_build_query($payload, '', '&', PHP_QUERY_RFC3986), $client->webhook_secret);
    }
}
