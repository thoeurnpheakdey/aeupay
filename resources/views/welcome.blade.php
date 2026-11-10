<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Payment Gateway') }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ rtrim(request()->getBaseUrl(), '/') }}/images/favicon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <nav class="navbar navbar-expand-lg bg-dark navbar-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-semibold d-flex align-items-center gap-2" href="{{ rtrim(request()->getBaseUrl(), '/') ?: '/' }}">
                <img src="{{ rtrim(request()->getBaseUrl(), '/') }}/images/aeu-logo.png" alt="Asia Euro University logo" width="38" height="38" class="object-fit-contain">
                AEU PAYMENT GATEWAY
            </a>
            <div class="d-flex align-items-center gap-3">
                <span class="navbar-text d-none d-md-inline">Laravel {{ app()->version() }}</span>
                <a class="btn btn-outline-light btn-sm" href="{{ route('login') }}">Login</a>
            </div>
        </div>
    </nav>

    <main class="container py-4 py-md-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-3 p-sm-4 p-md-5">
                        <span class="badge text-bg-success mb-3">System ready</span>
                        <h1 class="display-6 fw-bold">Payment Gateway API</h1>
                        <p class="lead text-secondary">
                            Laravel 12, Bootstrap 5 and MySQL are configured successfully.
                        </p>
                        <hr class="my-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="p-3 rounded bg-light h-100">
                                    <div class="fw-semibold">Authentication</div>
                                    <small class="text-secondary">JWT secured API</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 rounded bg-light h-100">
                                    <div class="fw-semibold">Payments</div>
                                    <small class="text-secondary">Order management</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 rounded bg-light h-100">
                                    <div class="fw-semibold">Reports</div>
                                    <small class="text-secondary">Revenue overview</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
