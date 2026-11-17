<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Payment | {{ config('app.name') }}</title>
    <link rel="icon" href="{{ rtrim(request()->getBaseUrl(), '/') }}/images/favicon.png">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-light">
<header class="py-3 px-4 text-white" style="background:#174aa5"><div class="container d-flex align-items-center gap-2"><img src="{{ rtrim(request()->getBaseUrl(), '/') }}/images/aeu-logo.png" width="42" alt="AEU"><strong>AEU PAYMENT GATEWAY</strong></div></header>
<main class="container py-5"><div class="card border-0 shadow-sm mx-auto khqr-checkout-card">
    <div id="payment-panel">
        <div class="khqr-card-header"><span>KHQR</span></div><div class="card-body p-4 p-md-5 text-center">
        <p class="text-secondary mb-1">Payment order</p><code>{{ $order->external_order_id ?: $order->payment_order_id }}</code>
        <h1 class="khqr-amount">{{ number_format((float) $order->amount, $order->currency === 'KHR' ? 0 : 2) }} {{ $order->currency }}</h1>
        <div class="khqr-qr-wrap"><img class="khqr-qr-image" src="{{ route('checkout.qr', ['payment_order' => $order, 'token' => $token]) }}" alt="Payment QR code"><span class="khqr-center-logo"><img src="{{ rtrim(request()->getBaseUrl(), '/') }}/images/aeu-logo.png" alt="AEU"></span></div>
        <p class="text-secondary mt-3 mb-2">Scan this QR code with your banking app.</p>
        @if($order->payment_url)<a class="btn btn-primary" href="{{ $order->payment_url }}" target="_blank" rel="noopener">Open PayWay</a>@endif
        <div id="payment-status" class="alert alert-info mt-4 mb-0">Waiting for payment confirmation...</div>
        </div>
    </div>
    <div id="success-panel" class="d-none py-5 text-center"><div class="display-3 text-success">&#10003;</div><h1 class="h3">Payment successful</h1><p class="text-secondary">Your payment has been confirmed.</p><a id="continue-link" class="btn btn-success d-none">Continue</a></div>
</div></main>
<script>
const statusUrl = @json(route('checkout.status', ['payment_order' => $order, 'token' => $token]));
const poll = async () => { try { const r=await fetch(statusUrl,{headers:{Accept:'application/json'}}), j=await r.json(); if(j.status==='success'){document.getElementById('payment-panel').classList.add('d-none');document.getElementById('success-panel').classList.remove('d-none');if(j.success_url){const a=document.getElementById('continue-link');a.href=j.success_url;a.classList.remove('d-none');setTimeout(()=>location.href=j.success_url,2500)}return} if(['expired','cancelled'].includes(j.status)){const e=document.getElementById('payment-status');e.className='alert alert-danger mt-4 mb-0';e.textContent=`Payment ${j.status}.`;return} } catch(e){} setTimeout(poll,4000) }; poll();
</script>
</body></html>
