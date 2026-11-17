<?php

namespace App\Http\Controllers;

use App\Models\PaymentOrder;
use App\Services\PayWayService;
use App\Http\Controllers\Api\PaymentQrController;
use Illuminate\Http\Request;
use RuntimeException;

class CheckoutController extends Controller
{
    public function show(Request $request, PaymentOrder $paymentOrder)
    {
        abort_unless($this->valid($request, $paymentOrder), 403);
        return view('checkout', ['order' => $paymentOrder, 'token' => $request->query('token')]);
    }

    public function qr(Request $request, PaymentOrder $paymentOrder, PaymentQrController $qr)
    {
        abort_unless($this->valid($request, $paymentOrder), 403);
        return $qr($paymentOrder);
    }

    public function status(Request $request, PaymentOrder $paymentOrder, PayWayService $payWay)
    {
        abort_unless($this->valid($request, $paymentOrder), 403);
        if ($paymentOrder->status === 'pending' && $paymentOrder->provider_reference) {
            try { $payWay->check($paymentOrder); } catch (RuntimeException $e) { report($e); }
        }
        $fresh = $paymentOrder->fresh();
        return response()->json(['status' => $fresh->status, 'success_url' => $fresh->success_url]);
    }

    private function valid(Request $request, PaymentOrder $order): bool
    {
        $token = (string) $request->query('token');
        return $token !== '' && $order->checkout_token_hash && hash_equals($order->checkout_token_hash, hash('sha256', $token));
    }
}
