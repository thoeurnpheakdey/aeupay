<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GatewaySetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    private const ALLOWED = [
        'aba_merchant_id', 'aba_api_url', 'aba_api_key', 'aba_public_key', 'aba_private_key', 'aba_webhook_secret',
        'aba_webhook_url', 'aba_payway_link', 'aba_environment', 'payment_expiration_minutes',
        'payway_gateway_url', 'payway_gateway_api_key',
        'default_currency', 'system_name', 'support_email', 'telegram_bot_token',
        'telegram_chat_id', 'telegram_enabled',
    ];

    private const SECRETS = ['aba_api_key', 'aba_private_key', 'aba_webhook_secret', 'payway_gateway_api_key', 'telegram_bot_token'];

    public function index(): JsonResponse
    {
        $settings = GatewaySetting::whereIn('key', self::ALLOWED)->get()->mapWithKeys(fn ($setting) => [
            $setting->key => $setting->is_secret && $setting->value ? '********' : $setting->value,
        ]);

        return response()->json($settings);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:4096'],
        ]);

        foreach ($data['settings'] as $key => $value) {
            abort_unless(in_array($key, self::ALLOWED, true), 422, "Unsupported setting: {$key}");
            if ($value === '********') {
                continue;
            }
            if ($key === 'aba_payway_link' && $value) {
                $url = parse_url($value);
                abort_unless(
                    ($url['scheme'] ?? null) === 'https' && strtolower((string) ($url['host'] ?? '')) === 'link.payway.com.kh',
                    422,
                    'The PayWay link must be a secure https://link.payway.com.kh URL.'
                );
            }
            if ($key === 'payway_gateway_url' && $value) {
                $url = parse_url($value);
                abort_unless(in_array($url['scheme'] ?? null, ['http', 'https'], true) && ! empty($url['host']), 422, 'The PayWay gateway URL is invalid.');
            }
            GatewaySetting::updateOrCreate(['key' => $key], ['value' => $value, 'is_secret' => in_array($key, self::SECRETS, true)]);
        }

        return $this->index();
    }
}
