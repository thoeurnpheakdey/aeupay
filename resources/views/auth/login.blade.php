<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | {{ config('app.name', 'Payment Gateway') }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ rtrim(request()->getBaseUrl(), '/') }}/images/favicon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="container min-vh-100 d-flex align-items-center justify-content-center py-3 py-md-5">
        <div class="card border-0 shadow-sm w-100" style="max-width: 440px">
            <div class="card-body p-3 p-sm-4 p-md-5">
                <div class="text-center mb-4">
                    <img src="{{ rtrim(request()->getBaseUrl(), '/') }}/images/aeu-logo.png" alt="Asia Euro University logo" width="72" height="72" class="object-fit-contain mb-3">
                    <h1 class="h3 fw-bold mb-2">AEU PAYMENT GATEWAY</h1>
                    <p class="text-secondary mb-0">Sign in to your account</p>
                </div>

                <div id="login-alert" class="alert alert-danger d-none" role="alert"></div>

                <form id="login-form" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control form-control-lg" id="email" autocomplete="username" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control form-control-lg" id="password" autocomplete="current-password" required>
                    </div>
                    <button id="login-button" class="btn btn-primary btn-lg w-100" type="submit">
                        <span id="login-spinner" class="spinner-border spinner-border-sm d-none me-2" aria-hidden="true"></span>
                        Login
                    </button>
                </form>
            </div>
        </div>
    </main>

    <script>
        (() => {
            const baseUrl = @json(rtrim(request()->getBaseUrl(), '/'));
            const form = document.getElementById('login-form');
            const alert = document.getElementById('login-alert');
            const button = document.getElementById('login-button');
            const spinner = document.getElementById('login-spinner');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');

            if (sessionStorage.getItem('access_token')) {
                window.location.href = `${baseUrl}/dashboard`;
                return;
            }

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                alert.classList.add('d-none');
                button.disabled = true;
                spinner.classList.remove('d-none');

                try {
                    const response = await fetch(`${baseUrl}/api/auth/login`, {
                        method: 'POST',
                        headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
                        body: JSON.stringify({email: emailInput.value, password: passwordInput.value}),
                    });
                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data.message || data.errors?.email?.[0] || 'Login failed.');
                    }

                    sessionStorage.setItem('access_token', data.access_token);
                    window.location.href = `${baseUrl}/dashboard`;
                } catch (error) {
                    alert.textContent = error.message;
                    alert.classList.remove('d-none');
                } finally {
                    button.disabled = false;
                    spinner.classList.add('d-none');
                }
            });
        })();
    </script>
</body>
</html>
