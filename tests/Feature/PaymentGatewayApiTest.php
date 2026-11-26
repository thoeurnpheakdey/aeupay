<?php

namespace Tests\Feature;

use App\Models\GatewaySetting;
use App\Models\GatewayClient;
use App\Models\PaymentOrder;
use App\Models\PaymentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentGatewayApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_access_protected_profile(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $login = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret-password'])
            ->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'user']);

        $this->withToken($login->json('access_token'))->getJson('/api/auth/me')
            ->assertOk()->assertJsonPath('email', $user->email);
    }

    public function test_user_can_login_with_username(): void
    {
        $user = User::factory()->create([
            'name' => 'administrator',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/auth/login', [
            'login' => $user->name,
            'password' => 'secret-password',
        ])->assertOk()->assertJsonPath('user.email', $user->email);
    }

    public function test_logout_revokes_the_jwt(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);
        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->json('access_token');

        $this->withToken($token)->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_authentication_pages_are_available(): void
    {
        $this->get('/login')->assertOk()->assertSee('Username or Email');
        $this->get('/dashboard')->assertOk()->assertSee('PAYMENT GATEWAY');
        $this->get('/payment-orders')->assertOk()->assertSee('Create Payment Order');
        $this->get('/reports')->assertOk()->assertSee('Payment Reports');
        $this->get('/settings')->assertOk()->assertSee('ABA PayWay');
        $this->get('/settings/payway')->assertOk()->assertSee('PayWay Settings')->assertDontSee('Private System Integrations');
        $this->get('/settings/api-integrations')->assertOk()->assertSee('API Integrations')->assertDontSee('Telegram Bot Settings');
        $this->get('/settings/telegram')->assertOk()->assertSee('Telegram Bot Settings')->assertDontSee('ABA PayWay Link');
    }

    public function test_payment_order_crud_encrypts_student_id_and_reports_revenue(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);
        $token = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret-password'])->json('access_token');

        $created = $this->withToken($token)->postJson('/api/payment-orders', [
            'student_id' => 'STU-0001',
            'payment_type' => 'parking',
            'amount' => 10,
            'currency' => 'USD',
        ])->assertCreated()->assertJsonPath('status', 'draft');

        $order = PaymentOrder::firstOrFail();
        $this->assertSame('STU-0001', $order->student_id);
        $this->assertNotSame('STU-0001', $order->getRawOriginal('student_id'));

        $this->withToken($token)->putJson('/api/payment-orders/'.$created->json('payment_order_id'), ['status' => 'success'])
            ->assertOk()->assertJsonPath('status', 'success');

        $this->withToken($token)->getJson('/api/reports/summary')
            ->assertOk()->assertJsonPath('total_orders', 1)->assertJsonPath('revenue.USD', 10);

        $this->withToken($token)->getJson('/api/reports/student?student_id=STU-0001')
            ->assertOk()->assertJsonPath('total', 1);
    }

    public function test_gateway_secrets_are_encrypted_and_masked(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);
        $token = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret-password'])->json('access_token');

        $this->withToken($token)->putJson('/api/settings', ['settings' => ['aba_api_key' => 'top-secret']])
            ->assertOk()->assertJsonPath('aba_api_key', '********');

        $setting = GatewaySetting::firstOrFail();
        $this->assertSame('top-secret', $setting->value);
        $this->assertNotSame('top-secret', $setting->getRawOriginal('value'));
    }

    public function test_private_system_can_create_idempotent_token_protected_checkout(): void
    {
        config(['services.payway.gateway_url' => null]);
        $user = User::factory()->create(['password' => 'secret-password']);
        $adminToken = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret-password'])->json('access_token');
        GatewaySetting::create(['key' => 'aba_payway_link', 'value' => 'https://link.payway.com.kh/aeu']);

        $clientResponse = $this->withToken($adminToken)->postJson('/api/gateway-clients', [
            'name' => 'Student Services',
            'code' => 'student_services',
            'callback_url' => 'https://student.example/api/payment-callback',
            'success_url' => 'https://student.example/payment/success',
        ])->assertCreated()->assertJsonStructure(['client', 'api_key', 'webhook_secret']);

        $apiKey = $clientResponse->json('api_key');
        $this->assertNotSame($apiKey, GatewayClient::firstOrFail()->api_key_hash);
        $this->postJson('/api/gateway/payment-orders', [])->assertUnauthorized();

        $payload = [
            'external_order_id' => 'LEAVE-2026-001',
            'student_id' => 'STU-001',
            'payment_type' => 'leave_request',
            'amount' => 2.50,
            'currency' => 'USD',
        ];
        $created = $this->withHeader('X-API-Key', $apiKey)->postJson('/api/gateway/payment-orders', $payload)
            ->assertCreated()->assertJsonPath('external_order_id', 'LEAVE-2026-001')
            ->assertJsonStructure(['checkout_url', 'qr_url']);

        $this->withHeader('X-API-Key', $apiKey)->postJson('/api/gateway/payment-orders', $payload)
            ->assertOk()->assertJsonPath('payment_order_id', $created->json('payment_order_id'));

        $this->get('/pay/'.$created->json('payment_order_id'))->assertForbidden();
        $this->get($created->json('checkout_url'))->assertOk()->assertSee('Waiting for payment confirmation');
        $this->get($created->json('qr_url'))->assertOk()->assertHeader('content-type', 'image/png');
    }

    public function test_private_system_can_open_a_signed_payment_link_without_exposing_api_key(): void
    {
        config(['services.payway.gateway_url' => null]);
        GatewaySetting::create(['key' => 'aba_payway_link', 'value' => 'https://link.payway.com.kh/aeu']);
        $user = User::factory()->create(['password' => 'secret-password']);
        $adminToken = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret-password'])->json('access_token');
        $credentials = $this->withToken($adminToken)->postJson('/api/gateway-clients', [
            'name' => 'Leave Link System',
            'code' => 'leave_link',
            'callback_url' => 'https://student.example/api/payment-callback',
        ])->assertCreated();

        $parameters = [
            'external_order_id' => 'LEAVE-LINK-001',
            'student_id' => 'STU-LINK-001',
            'payment_type' => 'leave_request',
            'amount' => '1.00',
            'currency' => 'USD',
            'description' => 'Digital leave request',
            'expires' => (string) (time() + 300),
        ];
        $parameters['signature'] = hash_hmac(
            'sha512',
            http_build_query($parameters, '', '&', PHP_QUERY_RFC3986),
            $credentials->json('webhook_secret')
        );

        $redirect = $this->get('/connect/leave_link/pay?'.http_build_query($parameters, '', '&', PHP_QUERY_RFC3986))
            ->assertRedirect();
        $checkoutUrl = $redirect->headers->get('Location');
        $this->get($checkoutUrl)->assertOk()->assertSee('Waiting for payment confirmation');
        $this->assertSame('LEAVE-LINK-001', PaymentOrder::firstOrFail()->external_order_id);

        $parameters['amount'] = '9.00';
        $this->get('/connect/leave_link/pay?'.http_build_query($parameters, '', '&', PHP_QUERY_RFC3986))->assertForbidden();
    }

    public function test_payment_types_search_and_qr_output_work(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);
        $token = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret-password'])->json('access_token');

        $this->assertTrue(PaymentType::where('code', 'parking')->exists());

        $order = $this->withToken($token)->postJson('/api/payment-orders', [
            'student_id' => 'SEARCH-100',
            'payment_type' => 'parking',
            'amount' => 5,
            'khqr_text' => '00020101021229370016A000000677010111021300000000000005802KH5910AEU TEST6008PHNOM PENH6304A13A',
        ])->assertCreated();

        $this->withToken($token)->getJson('/api/payment-orders?student_id=SEARCH-100')
            ->assertOk()->assertJsonPath('total', 1);

        $this->get('/api/payment-orders/'.$order->json('payment_order_id').'/qr')
            ->assertOk()->assertHeader('content-type', 'image/png');
    }

    public function test_payway_checkout_generation_and_verified_settlement_work(): void
    {
        Http::fake([
            'https://gateway.test/api/payment-gateway/v1/payments/generate-qr' => Http::response([
                'qrString' => '000201010212TESTKHQR6304ABCD',
                'qrImage' => 'data:image/png;base64,TEST',
                'abapay_deeplink' => 'abamobilebank://ababank.com?type=payway&qrcode=TEST',
                'status' => ['code' => '0', 'message' => 'Success.', 'trace_id' => 'trace-100'],
            ]),
            'https://gateway.test/api/payment-gateway/v1/payments/check-transaction-2' => fn ($request) => Http::response([
                'data' => [
                    'payment_status_code' => 0,
                    'payment_status' => 'APPROVED',
                    'original_amount' => 10,
                    'payment_currency' => 'USD',
                    'apv' => '753786',
                ],
                'status' => ['code' => '00', 'message' => 'Success!', 'tran_id' => $request['tran_id']],
            ]),
        ]);

        GatewaySetting::create(['key' => 'aba_api_url', 'value' => 'https://gateway.test']);
        GatewaySetting::create(['key' => 'aba_merchant_id', 'value' => 'aeu.sandbox']);
        GatewaySetting::create(['key' => 'aba_api_key', 'value' => 'server-secret', 'is_secret' => true]);

        $user = User::factory()->create(['password' => 'secret-password']);
        $token = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret-password'])->json('access_token');
        $orderId = $this->withToken($token)->postJson('/api/payment-orders', [
            'student_id' => 'PAYWAY-100',
            'payment_type' => 'parking',
            'amount' => 10,
            'currency' => 'USD',
        ])->json('payment_order_id');

        $checkout = $this->withToken($token)->postJson('/api/payment-orders/'.$orderId.'/payway')
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('qr_string', '000201010212TESTKHQR6304ABCD')
            ->assertJsonPath('deeplink', 'abamobilebank://ababank.com?type=payway&qrcode=TEST');

        Http::assertSent(fn ($request) => $request->url() === 'https://gateway.test/api/payment-gateway/v1/payments/generate-qr'
            && $request['merchant_id'] === 'aeu.sandbox'
            && $request['payment_option'] === 'abapay_khqr'
            && $request['amount'] === '10.00'
            && $request['hash'] !== '');

        $payment = PaymentOrder::where('payment_order_id', $orderId)->firstOrFail();
        $this->assertSame($checkout->json('tran_id'), $payment->provider_reference);
        $this->assertNull($payment->provider_token);

        $this->withToken($token)->getJson('/api/payment-orders/'.$orderId.'/payway/status')
            ->assertOk()->assertJsonPath('status', 'paid');
        Http::assertSent(fn ($request) => $request->url() === 'https://gateway.test/api/payment-gateway/v1/payments/check-transaction-2'
            && $request['merchant_id'] === 'aeu.sandbox'
            && $request['tran_id'] === $payment->provider_reference
            && $request['hash'] !== '');
        $this->assertSame('success', PaymentOrder::where('payment_order_id', $orderId)->firstOrFail()->status);
    }

    public function test_payway_link_can_generate_a_manual_payment_qr_without_api_credentials(): void
    {
        Http::fake();
        config(['services.payway.gateway_url' => null]);
        GatewaySetting::create(['key' => 'aba_payway_link', 'value' => 'https://link.payway.com.kh/AEUTEST']);

        $user = User::factory()->create(['password' => 'secret-password']);
        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->json('access_token');
        $orderId = $this->withToken($token)->postJson('/api/payment-orders', [
            'student_id' => 'LINK-QR-100',
            'payment_type' => 'parking',
            'amount' => 1,
            'currency' => 'USD',
        ])->json('payment_order_id');

        $this->withToken($token)->postJson('/api/payment-orders/'.$orderId.'/payway')
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('qr_string', 'https://link.payway.com.kh/AEUTEST')
            ->assertJsonPath('payment_url', 'https://link.payway.com.kh/AEUTEST')
            ->assertJsonPath('verification_mode', 'manual');

        Http::assertNothingSent();
    }

    public function test_payway_link_gateway_generates_dynamic_khqr_and_verifies_payment(): void
    {
        Http::fake([
            'http://127.0.0.1:5000/api/create-tran' => Http::response([
                'success' => true,
                'tran_id' => 'PW-LINK-100',
                'client_id' => 'client-100',
                'token' => 'gateway-token',
                'qr_string' => '000201010212DYNAMIC-KHQR6304ABCD',
                'qr_code' => 'data:image/png;base64,DYNAMIC',
                'abapay_deeplink' => 'abamobilebank://ababank.com?type=payway&qrcode=DYNAMIC',
                'expire_in' => 300,
            ]),
            'http://127.0.0.1:5000/api/check-payment-status' => Http::response([
                'success' => true,
                'isPaid' => true,
                'status' => 'approved',
                'data' => [
                    'action' => 'approved',
                    'tran_id' => 'PW-LINK-100',
                    'amount' => 7.5,
                    'currency' => 'USD',
                    'transaction_ref' => 'ABA-100',
                ],
            ]),
        ]);
        GatewaySetting::create(['key' => 'aba_payway_link', 'value' => 'https://link.payway.com.kh/AEUTEST']);
        GatewaySetting::create(['key' => 'payway_gateway_url', 'value' => 'http://127.0.0.1:5000']);
        GatewaySetting::create(['key' => 'payway_gateway_api_key', 'value' => 'private-key', 'is_secret' => true]);

        $user = User::factory()->create(['password' => 'secret-password']);
        $auth = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret-password'])->json('access_token');
        $orderId = $this->withToken($auth)->postJson('/api/payment-orders', [
            'student_id' => 'DYNAMIC-100',
            'payment_type' => 'parking',
            'amount' => 7.5,
            'currency' => 'USD',
        ])->json('payment_order_id');

        $this->withToken($auth)->postJson('/api/payment-orders/'.$orderId.'/payway')
            ->assertOk()
            ->assertJsonPath('tran_id', 'PW-LINK-100')
            ->assertJsonPath('qr_string', '000201010212DYNAMIC-KHQR6304ABCD')
            ->assertJsonPath('verification_mode', 'automatic');

        Http::assertSent(fn ($request) => $request->url() === 'http://127.0.0.1:5000/api/create-tran'
            && $request->hasHeader('X-API-Key', 'private-key')
            && $request['payment_link'] === 'https://link.payway.com.kh/AEUTEST'
            && $request['amount'] === '7.50');

        $this->withToken($auth)->getJson('/api/payment-orders/'.$orderId.'/payway/status')
            ->assertOk()->assertJsonPath('status', 'paid');
        $this->assertSame('success', PaymentOrder::where('payment_order_id', $orderId)->firstOrFail()->status);
        Http::assertSent(fn ($request) => $request->url() === 'http://127.0.0.1:5000/api/check-payment-status'
            && $request['tran_id'] === 'PW-LINK-100'
            && $request['client_id'] === 'client-100'
            && $request['token'] === 'gateway-token');
    }

    public function test_user_can_update_profile_and_manage_profile_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['password' => 'secret-password']);
        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->json('access_token');

        $this->get('/profile')->assertOk()->assertSee('Profile information');
        $response = $this->withToken($token)->post('/api/profile', [
            'name' => 'Updated Administrator',
            'email' => 'updated@example.com',
            'photo' => UploadedFile::fake()->image('avatar.jpg', 300, 300),
        ])->assertOk()
            ->assertJsonPath('user.name', 'Updated Administrator')
            ->assertJsonPath('user.email', 'updated@example.com');

        $user->refresh();
        Storage::disk('public')->assertExists($user->profile_photo_path);
        $this->get(parse_url($response->json('user.profile_photo_url'), PHP_URL_PATH))->assertOk();

        $photoPath = $user->profile_photo_path;
        $this->withToken($token)->deleteJson('/api/profile/photo')
            ->assertOk()->assertJsonPath('user.profile_photo_url', null);
        Storage::disk('public')->assertMissing($photoPath);
    }
}
