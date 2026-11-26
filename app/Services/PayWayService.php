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
        if (! $this->setting('aba_merchant_id') || ! $this->setting('aba_api_key')) {
            if ($this->setting('payway_gateway_url')) {
                return $this->createGatewayCheckout($order);
            }
            return $this->createLinkCheckout($order);
        }

        $merchantId = $this->requiredSetting('aba_merchant_id', 'ABA PayWay Merchant ID');
        $apiKey = $this->requiredSetting('aba_api_key', 'ABA PayWay API key');
        $transactionId = substr(str_replace('-', '', $order->payment_order_id), 0, 20);
        $amount = $order->currency === 'KHR' ? (string) round((float) $order->amount) : number_format((float) $order->amount, 2, '.', '');
        $lifetime = max(1, min(30, (int) now()->diffInMinutes($order->expires_at, false)));
        $items = base64_encode(json_encode([[
            'name' => $order->description ?: str_replace('_', ' ', $order->payment_type),
            'quantity' => 1,
            'price' => $amount,
        ]], JSON_UNESCAPED_SLASHES));

        // Field order follows the official ABA QR API request contract.
        $payload = [
            'req_time' => gmdate('YmdHis'),
            'merchant_id' => $merchantId,
            'tran_id' => $transactionId,
            'first_name' => 'AEU',
            'last_name' => 'Student',
            'email' => (string) ($this->setting('support_email') ?: ''),
            'phone' => '',
            'amount' => $amount,
            'purchase_type' => 'purchase',
            'payment_option' => 'abapay_khqr',
            'items' => $items,
            'currency' => $order->currency,
            'callback_url' => base64_encode(url('/api/payway/webhook')),
            'return_deeplink' => null,
            'custom_fields' => null,
            'return_params' => json_encode(['order_id' => $order->payment_order_id], JSON_UNESCAPED_SLASHES),
            'payout' => null,
            'lifetime' => $lifetime,
            'qr_image_template' => 'template3_color',
        ];
        $payload['hash'] = $this->hash($payload, $apiKey);

        $response = $this->client()->post($this->baseUrl().'/api/payment-gateway/v1/payments/generate-qr', $payload);
        $body = $response->json() ?: [];
        if (! $response->successful() || (string) data_get($body, 'status.code') !== '0') {
            throw new RuntimeException(data_get($body, 'status.message') ?: 'ABA PayWay rejected the QR request (HTTP '.$response->status().').');
        }
        $qrString = data_get($body, 'qrString');
        if (! is_string($qrString) || $qrString === '') {
            throw new RuntimeException('ABA PayWay returned an incomplete QR response.');
        }

        $order->update([
            'status' => 'pending',
            'provider_reference' => $transactionId,
            'provider_token' => null,
            'khqr_text' => $qrString,
            'payment_url' => $this->setting('aba_payway_link'),
            'expires_at' => now()->addMinutes($lifetime),
            'metadata' => array_merge($order->metadata ?? [], Arr::whereNotNull([
                'payway_qr_image' => data_get($body, 'qrImage'),
                'payway_deeplink' => data_get($body, 'abapay_deeplink'),
                'payway_trace_id' => data_get($body, 'status.trace_id'),
            ])),
        ]);

        return $this->checkoutPayload($order->fresh());
    }

    public function check(PaymentOrder $order): array
    {
        if ($order->status === 'success') return ['status' => 'paid', 'order' => $order];
        if ($order->expires_at?->isPast()) {
            $order->update(['status' => 'expired']);
            return ['status' => 'expired', 'order' => $order->fresh()];
        }
        if (! $order->provider_reference) return ['status' => $order->status, 'order' => $order];

        if (data_get($order->metadata, 'payway_mode') === 'link_gateway') {
            return $this->checkGatewayCheckout($order);
        }

        $payload = [
            'req_time' => gmdate('YmdHis'),
            'merchant_id' => $this->requiredSetting('aba_merchant_id', 'ABA PayWay Merchant ID'),
            'tran_id' => $order->provider_reference,
        ];
        $payload['hash'] = $this->hash($payload, $this->requiredSetting('aba_api_key', 'ABA PayWay API key'));
        $response = $this->client()->post($this->baseUrl().'/api/payment-gateway/v1/payments/check-transaction-2', $payload);
        $body = $response->json() ?: [];
        if (! $response->successful()) throw new RuntimeException('ABA PayWay status check failed (HTTP '.$response->status().').');

        $approved = (string) data_get($body, 'status.code') === '00'
            && (int) data_get($body, 'data.payment_status_code', -1) === 0
            && strtoupper((string) data_get($body, 'data.payment_status')) === 'APPROVED';
        if (! $approved) return ['status' => 'pending', 'order' => $order];

        $this->settle($order, $body);
        return ['status' => 'paid', 'order' => $order->fresh()];
    }

    public function checkoutPayload(PaymentOrder $order): array
    {
        return [
            'order_id' => $order->payment_order_id,
            'tran_id' => $order->provider_reference,
            'amount' => $order->amount,
            'currency' => $order->currency,
            'status' => $order->status,
            'qr_code' => data_get($order->metadata, 'payway_qr_image') ?: url('/api/payment-orders/'.$order->payment_order_id.'/qr'),
            'qr_string' => $order->khqr_text,
            'deeplink' => data_get($order->metadata, 'payway_deeplink'),
            'payment_url' => $order->payment_url,
            'expires_at' => $order->expires_at?->toIso8601String(),
            'status_url' => url('/api/payment-orders/'.$order->payment_order_id.'/payway/status'),
            'verification_mode' => $order->provider_reference ? 'automatic' : 'manual',
        ];
    }

    private function createLinkCheckout(PaymentOrder $order): array
    {
        $paymentLink = $this->requiredSetting('aba_payway_link', 'ABA PayWay Link');
        $minutes = max(1, min(30, (int) ($this->setting('payment_expiration_minutes') ?: 5)));
        $metadata = $order->metadata ?? [];
        unset($metadata['payway_qr_image'], $metadata['payway_deeplink'], $metadata['payway_trace_id']);

        $order->update([
            'status' => 'pending',
            'provider_reference' => null,
            'provider_token' => null,
            'khqr_text' => $paymentLink,
            'payment_url' => $paymentLink,
            'expires_at' => now()->addMinutes($minutes),
            'metadata' => array_merge($metadata, ['payway_mode' => 'link']),
        ]);

        return $this->checkoutPayload($order->fresh());
    }

    private function createGatewayCheckout(PaymentOrder $order): array
    {
        $paymentLink = $this->requiredSetting('aba_payway_link', 'ABA PayWay Link');
        $minutes = max(1, min(30, (int) ($this->setting('payment_expiration_minutes') ?: 5)));
        $response = $this->gatewayClient()->post($this->gatewayUrl().'/api/create-tran', [
            'payment_link' => $paymentLink,
            'amount' => $order->currency === 'KHR'
                ? (string) round((float) $order->amount)
                : number_format((float) $order->amount, 2, '.', ''),
            'currency' => $order->currency,
            'order_id' => $order->payment_order_id,
            'items' => [[
                'name' => $order->description ?: str_replace('_', ' ', $order->payment_type),
                'quantity' => 1,
                'price' => (float) $order->amount,
            ]],
            'expires_in_minutes' => $minutes,
        ]);
        $payload = $response->json() ?: [];
        $data = is_array($payload['data'] ?? null) ? array_merge($payload, $payload['data']) : $payload;

        if (! $response->successful() || ($payload['success'] ?? true) !== true) {
            throw new RuntimeException($payload['error'] ?? $payload['message'] ?? 'PayWay link gateway rejected the checkout request.');
        }

        $transactionId = $data['tran_id'] ?? null;
        $qrString = $data['qr_string'] ?? null;
        $clientId = $data['client_id'] ?? null;
        $token = $data['token'] ?? null;
        if (! is_string($transactionId) || $transactionId === '' || ! is_string($qrString) || $qrString === '' || (! $clientId && ! $token)) {
            throw new RuntimeException('PayWay link gateway returned an incomplete KHQR session.');
        }

        $expiresAt = ! empty($data['expires_at'])
            ? now()->parse($data['expires_at'])
            : now()->addSeconds(max(1, (int) ($data['expire_in'] ?? ($minutes * 60))));
        $metadata = $order->metadata ?? [];
        unset($metadata['payway_trace_id']);

        $order->update([
            'status' => 'pending',
            'provider_reference' => $transactionId,
            'provider_token' => $token ? (string) $token : null,
            'khqr_text' => $qrString,
            'payment_url' => $paymentLink,
            'expires_at' => $expiresAt,
            'metadata' => array_merge($metadata, Arr::whereNotNull([
                'payway_mode' => 'link_gateway',
                'payway_client_id' => $clientId ? (string) $clientId : null,
                'payway_qr_image' => $data['qr_code'] ?? $data['qr_image'] ?? null,
                'payway_deeplink' => $data['abapay_deeplink'] ?? $data['deeplink'] ?? null,
            ])),
        ]);

        return $this->checkoutPayload($order->fresh());
    }

    private function checkGatewayCheckout(PaymentOrder $order): array
    {
        $response = $this->gatewayClient()->post($this->gatewayUrl().'/api/check-payment-status', Arr::whereNotNull([
            'tran_id' => $order->provider_reference,
            'client_id' => data_get($order->metadata, 'payway_client_id'),
            'token' => $order->provider_token,
        ]));
        $payload = $response->json() ?: [];
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        if (! $response->successful() || ($payload['success'] ?? true) !== true) {
            throw new RuntimeException($payload['error'] ?? $payload['message'] ?? 'PayWay link gateway status check failed.');
        }

        $status = strtolower((string) ($data['action'] ?? $data['status'] ?? $payload['action'] ?? $payload['status'] ?? 'pending'));
        $approved = ($payload['approved'] ?? $payload['isPaid'] ?? false) === true
            && in_array($status, ['approved', 'paid'], true);
        if (! $approved) {
            if ($status === 'expired') $order->update(['status' => 'expired']);
            return ['status' => $status === 'expired' ? 'expired' : 'pending', 'order' => $order->fresh()];
        }

        $amount = $data['amount'] ?? null;
        $currency = strtoupper((string) ($data['currency'] ?? ''));
        $transactionId = (string) ($data['tran_id'] ?? $order->provider_reference);
        if (! is_numeric($amount) || abs((float) $amount - (float) $order->amount) > 0.00001
            || $currency !== strtoupper($order->currency)
            || ! hash_equals((string) $order->provider_reference, $transactionId)) {
            throw new RuntimeException('PayWay link gateway confirmation does not match this payment order.');
        }

        DB::transaction(function () use ($order, $data): void {
            $locked = PaymentOrder::lockForUpdate()->findOrFail($order->id);
            if ($locked->status === 'success') return;
            if ($locked->status !== 'pending' || $locked->expires_at?->isPast()) {
                throw new RuntimeException('This PayWay checkout is no longer active.');
            }
            $locked->update([
                'status' => 'success',
                'paid_at' => now(),
                'metadata' => array_merge($locked->metadata ?? [], Arr::whereNotNull([
                    'payway_transaction_ref' => $data['transaction_ref'] ?? null,
                    'payway_paid_at' => $data['paid_at'] ?? null,
                ])),
            ]);
        }, 3);
        $this->notifyClient($order->fresh());

        return ['status' => 'paid', 'order' => $order->fresh()];
    }

    private function settle(PaymentOrder $order, array $payload): void
    {
        $transaction = (string) data_get($payload, 'status.tran_id');
        $amount = data_get($payload, 'data.original_amount', data_get($payload, 'data.total_amount'));
        $currency = strtoupper((string) data_get($payload, 'data.payment_currency'));
        $mismatches = [];
        if ($transaction !== (string) $order->provider_reference) $mismatches[] = 'transaction';
        if (! is_numeric($amount) || abs((float) $amount - (float) $order->amount) > 0.00001) $mismatches[] = 'amount';
        if ($currency !== strtoupper($order->currency)) $mismatches[] = 'currency';
        if ($mismatches !== []) throw new RuntimeException('ABA PayWay confirmation does not match this payment order ('.implode(', ', $mismatches).').');

        DB::transaction(function () use ($order, $payload): void {
            $locked = PaymentOrder::lockForUpdate()->findOrFail($order->id);
            if ($locked->status === 'success') return;
            if ($locked->status !== 'pending' || $locked->expires_at?->isPast()) throw new RuntimeException('This ABA PayWay checkout is no longer active.');
            $locked->update([
                'status' => 'success',
                'paid_at' => now(),
                'metadata' => array_merge($locked->metadata ?? [], Arr::whereNotNull([
                    'payway_apv' => data_get($payload, 'data.apv'),
                    'payway_transaction_date' => data_get($payload, 'data.transaction_date'),
                ])),
            ]);
        }, 3);

        $this->notifyClient($order->fresh());
    }

    public function notifyClient(PaymentOrder $order): void
    {
        $client = $order->gatewayClient;
        $callbackUrl = $order->callback_url ?: $client?->callback_url;
        if (! $client || ! $callbackUrl || ! $client->webhook_secret) return;

        $payload = [
            'event' => 'payment.success',
            'payment_order_id' => $order->payment_order_id,
            'external_order_id' => $order->external_order_id,
            'status' => $order->status,
            'amount' => (string) $order->amount,
            'currency' => $order->currency,
            'paid_at' => $order->paid_at?->toIso8601String(),
        ];
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $signature = hash_hmac('sha512', $json, $client->webhook_secret);

        try {
            $response = Http::acceptJson()->asJson()->timeout(15)->retry(3, 250, throw: false)
                ->withHeaders(['X-AEUPay-Signature' => $signature, 'X-AEUPay-Event' => 'payment.success'])
                ->withBody($json, 'application/json')->post($callbackUrl);
            $order->update(['metadata' => array_merge($order->metadata ?? [], [
                'client_callback_status' => $response->status(),
                'client_callback_at' => now()->toIso8601String(),
            ])]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function hash(array $payload, string $apiKey): string
    {
        $value = implode('', array_map(static fn ($item) => $item === null ? '' : (string) $item, $payload));
        return base64_encode(hash_hmac('sha512', $value, $apiKey, true));
    }

    private function client(): PendingRequest
    {
        return Http::acceptJson()->asJson()->connectTimeout(10)->timeout(30)
            ->withHeaders(['Referer' => rtrim((string) config('app.url'), '/').'/']);
    }

    private function gatewayClient(): PendingRequest
    {
        $request = Http::acceptJson()->asJson()->connectTimeout(5)->timeout(90);
        if ($apiKey = $this->setting('payway_gateway_api_key')) {
            $request = $request->withHeaders(['X-API-Key' => $apiKey]);
        }
        return $request;
    }

    private function gatewayUrl(): string
    {
        return rtrim($this->requiredSetting('payway_gateway_url', 'PayWay link gateway URL'), '/');
    }

    private function baseUrl(): string
    {
        if ($configured = $this->setting('aba_api_url')) return rtrim($configured, '/');
        return $this->setting('aba_environment') === 'production'
            ? 'https://checkout.payway.com.kh'
            : 'https://checkout-sandbox.payway.com.kh';
    }

    private function requiredSetting(string $key, string $label): string
    {
        return $this->setting($key) ?: throw new RuntimeException($label.' is not configured.');
    }

    private function setting(string $key): ?string
    {
        $value = GatewaySetting::where('key', $key)->first()?->value;
        if ((! is_string($value) || $value === '') && array_key_exists($key, $this->configSettings())) {
            $value = $this->configSettings()[$key];
        }
        return is_string($value) && $value !== '' ? $value : null;
    }

    private function configSettings(): array
    {
        return [
            'aba_merchant_id' => config('services.payway.merchant_id'),
            'aba_api_key' => config('services.payway.api_key'),
            'aba_environment' => config('services.payway.environment'),
            'aba_api_url' => config('services.payway.api_url'),
            'payment_expiration_minutes' => (string) config('services.payway.expiration_minutes'),
            'support_email' => config('services.payway.support_email'),
            'payway_gateway_url' => config('services.payway.gateway_url'),
            'payway_gateway_api_key' => config('services.payway.gateway_api_key'),
        ];
    }
}
