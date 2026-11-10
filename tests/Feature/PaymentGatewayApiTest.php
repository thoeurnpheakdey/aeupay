<?php

namespace Tests\Feature;

use App\Models\GatewaySetting;
use App\Models\PaymentOrder;
use App\Models\PaymentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->get('/login')->assertOk()->assertSee('Sign in to your account');
        $this->get('/dashboard')->assertOk()->assertSee('PAYMENT GATEWAY');
        $this->get('/payment-orders')->assertOk()->assertSee('Create Payment Order');
        $this->get('/reports')->assertOk()->assertSee('Payment Reports');
        $this->get('/settings')->assertOk()->assertSee('ABA PayWay');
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
}
