<?php

namespace App\Services;

use App\Models\GatewaySetting;
use App\Models\PaymentOrder;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayWayService
{
    public function createCheckout(PaymentOrder $order): array
    {
        $gateway = $this->setting('aba_api_url');
        $paymentLink = $this->setting('aba_payway_link');
        if (! $gateway || ! $paymentLink) {
            throw new RuntimeException('PayWay API URL and payment link must be configured first.');
        }

        $response = $this->client()->post(rtrim($gateway, '/').'/api/create-tran', [
            'amount' => number_format((float) $order->amount, 2, '.', ''),
            'currency' => $order->currency,
            'payment_link' => $paymentLink,
            'expires_in_minutes' => max(1, now()->diffInMinutes($order->expires_at, false)),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('PayWay rejected the checkout request (HTTP '.$response->status().').');
        }

        $payload = $response->json() ?: [];
        if (($payload['success'] ?? false) !== true) {
            throw new RuntimeException($payload['error'] ?? 'PayWay gateway request failed.');
        }
        $clientId = data_get($payload, 'client_id');
        $token = data_get($payload, 'token');
        $qrString = data_get($payload, 'qr_string');
        if (! $clientId || ! $token || ! $qrString) {
            throw new RuntimeException('PayWay returned an incomplete checkout.');
        }

        $expires = (int) ($payload['expire_in'] ?? 300);
        $expiresAt = $expires > 1000000000 ? now()->setTimestamp($expires) : now()->addSeconds(max(1, $expires));

        $metadata = array_merge($order->metadata ?? [], Arr::whereNotNull([
            'payway_deeplink' => data_get($payload, 'deeplink') ?? data_get($payload, 'abapay_deeplink'),
        ]));
        $order->update([
            'status' => 'pending',
            'provider_reference' => $clientId,
            'provider_token' => $token,
            'khqr_text' => $qrString,
            'payment_url' => $paymentLink,
            'expires_at' => $expiresAt,
            'metadata' => $metadata,
        ]);

        return $this->checkoutPayload($order->fresh());
    }

    public function check(PaymentOrder $order): array
    {
        if ($order->status === 'success') {
            return ['status' => 'paid', 'order' => $order];
        }
        if ($order->expires_at?->isPast()) {
            $order->update(['status' => 'expired']);

            return ['status' => 'expired', 'order' => $order->fresh()];
        }
        if (! $order->provider_reference || ! $order->provider_token) {
            return ['status' => $order->status, 'order' => $order];
        }

        $gateway = $this->setting('aba_api_url');
        if (! $gateway) {
            throw new RuntimeException('PayWay API URL is not configured.');
        }
        $response = $this->client()->post(rtrim($gateway, '/').'/api/check-payment-status', [
            'client_id' => $order->provider_reference,
            'token' => $order->provider_token,
        ]);
        if (! $response->successful()) {
            throw new RuntimeException('PayWay status check failed (HTTP '.$response->status().').');
        }
        $payload = $response->json() ?: [];
        if (! $this->isPaid($payload)) {
            return ['status' => 'pending', 'order' => $order];
        }

        $this->settle($order, $payload);

        return ['status' => 'paid', 'order' => $order->fresh()];
    }

    public function checkoutPayload(PaymentOrder $order): array
    {
        return [
            'order_id' => $order->payment_order_id,
            'client_id' => $order->provider_reference,
            'amount' => $order->amount,
            'currency' => $order->currency,
            'status' => $order->status,
            'qr_code' => $order->khqr_text ? url('/api/payment-orders/'.$order->payment_order_id.'/qr') : $order->qr_code_url,
            'qr_string' => $order->khqr_text,
            'deeplink' => data_get($order->metadata, 'payway_deeplink'),
            'payment_url' => $order->payment_url,
            'expires_at' => $order->expires_at?->toIso8601String(),
            'status_url' => url('/api/payment-orders/'.$order->payment_order_id.'/payway/status'),
        ];
    }

    private function settle(PaymentOrder $order, array $payload): void
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $amount = $data['amount'] ?? $data['paid_amount'] ?? null;
        $currency = strtoupper((string) ($data['currency'] ?? ''));

        $mismatches = [];
        if (! is_numeric($amount) || abs((float) $amount - (float) $order->amount) > 0.00001) {
            $mismatches[] = 'amount';
        }
        if ($currency !== strtoupper($order->currency)) {
            $mismatches[] = 'currency';
        }
        if ($mismatches !== []) {
            throw new RuntimeException('PayWay confirmation does not match this payment order ('.implode(', ', $mismatches).').');
        }

        DB::transaction(function () use ($order, $data): void {
            $locked = PaymentOrder::lockForUpdate()->findOrFail($order->id);
            if ($locked->status === 'success') {
                return;
            }
            if ($locked->status !== 'pending' || $locked->expires_at?->isPast()) {
                throw new RuntimeException('This PayWay checkout is no longer active.');
            }
            $locked->update([
                'status' => 'success',
                'paid_at' => now(),
                'metadata' => array_merge($locked->metadata ?? [], Arr::whereNotNull([
                    'payway_payment_id' => $data['payment_id'] ?? null,
                    'payway_receipt_reference' => $data['reference'] ?? null,
                ])),
            ]);
        }, 3);
    }

    private function isPaid(array $payload): bool
    {
        $status = strtolower((string) (data_get($payload, 'data.action') ?? data_get($payload, 'action') ?? data_get($payload, 'data.status') ?? data_get($payload, 'status')));
        $approved = filter_var($payload['approved'] ?? $payload['isPaid'] ?? $payload['is_paid'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return $approved && in_array($status, ['paid', 'approved', 'success'], true);
    }

    private function client(): PendingRequest
    {
        $client = Http::acceptJson()->timeout(20);
        if ($key = $this->setting('aba_api_key')) {
            $client = $client->withHeaders(['X-API-Key' => $key]);
        }

        return $client;
    }

    private function setting(string $key): ?string
    {
        $value = GatewaySetting::where('key', $key)->first()?->value;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
