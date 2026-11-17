<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'AEU Payment Gateway') }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ rtrim(request()->getBaseUrl(), '/') }}/images/favicon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="home-page">
    <header class="admin-topbar d-flex align-items-center">
        <div class="container home-topbar-inner d-flex align-items-center">
            <a class="brand d-flex align-items-center gap-2 text-white text-decoration-none" href="{{ rtrim(request()->getBaseUrl(), '/') ?: '/' }}">
                <img class="navbar-brand-logo" src="{{ rtrim(request()->getBaseUrl(), '/') }}/images/aeu-logo.png" alt="Asia Euro University logo">
                <span>AEU PAYMENT GATEWAY</span>
            </a>
            <div class="ms-auto">
                <a class="home-login-button" href="{{ route('login') }}" aria-label="Login" title="Login">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M10 5V3h9a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-9v-2"/>
                        <path d="M14 12H3m4-4-4 4 4 4"/>
                    </svg>
                </a>
            </div>
        </div>
    </header>
    <main class="home-main">
        <div class="container">
            <section class="app-promo app-promo-banner" aria-label="Download the AEU Mobile App">
                <img src="{{ rtrim(request()->getBaseUrl(), '/') }}/images/aeu-mobile-banner-v2.png" alt="AEU Mobile App download banner with App Store and Google Play QR codes">
                <div class="app-banner-marquee" aria-label="កម្មវិធីនេះមាននៅ App Store និង Play Store">
                    <span>កម្មវិធីនេះមាននៅ App Store និង Play Store</span>
                </div>
            </section>
        </div>
    </main>
    @include('partials.public-footer')
</body>
</html>
