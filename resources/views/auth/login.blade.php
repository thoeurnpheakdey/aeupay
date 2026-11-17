<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | {{ config('app.name', 'Payment Gateway') }}</title>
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
                <a class="home-login-button" href="{{ rtrim(request()->getBaseUrl(), '/') ?: '/' }}" aria-label="Back to homepage" title="Back to homepage">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 11 8-7 8 7"/><path d="M6 10v10h12V10M10 20v-6h4v6"/></svg>
                </a>
            </div>
        </div>
    </header>
    <main class="login-main container d-flex align-items-center justify-content-center py-4 py-md-5">
        <div class="login-card w-100">
            <div class="login-card-body">
                <div class="login-heading">
                    <h1>Login</h1>
                    <p>Enter your account details to continue.</p>
                </div>

                <div id="login-alert" class="alert alert-danger d-none" role="alert"></div>

                <form id="login-form" novalidate>
                    <div class="login-field">
                        <label for="login">Username or Email</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7 8a7 7 0 0 0-14 0"/></svg>
                            <input type="text" id="login" placeholder="Enter your username or email" autocomplete="username" required autofocus>
                        </div>
                    </div>
                    <div class="login-field">
                        <label for="password">Password</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            <input type="password" id="password" placeholder="Enter your password" autocomplete="current-password" required>
                        </div>
                    </div>
                    <label class="login-remember">
                        <input type="checkbox" id="remember-email">
                        <span>Remember Me</span>
                    </label>
                    <div class="login-verification" id="login-verification">
                        <span id="verification-label">Slide I'm not a Robot <b aria-hidden="true">›</b></span>
                        <input type="range" id="verification-slider" min="0" max="100" value="0" aria-label="Slide to verify you are not a robot">
                    </div>
                    <button id="login-button" class="login-submit" type="submit">
                        <span id="login-spinner" class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                        <span>Login</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </main>

    @include('partials.public-footer')

    <script>
        (() => {
            const baseUrl = @json(rtrim(request()->getBaseUrl(), '/'));
            const form = document.getElementById('login-form');
            const alert = document.getElementById('login-alert');
            const button = document.getElementById('login-button');
            const spinner = document.getElementById('login-spinner');
            const loginInput = document.getElementById('login');
            const passwordInput = document.getElementById('password');
            const rememberEmail = document.getElementById('remember-email');
            const verification = document.getElementById('login-verification');
            const verificationSlider = document.getElementById('verification-slider');
            const verificationLabel = document.getElementById('verification-label');
            let isVerified = false;

            const savedLogin = localStorage.getItem('remembered_login') || localStorage.getItem('remembered_login_email');
            if (savedLogin) {
                loginInput.value = savedLogin;
                rememberEmail.checked = true;
            }

            verificationSlider.addEventListener('input', () => {
                verificationSlider.style.setProperty('--slider-progress', `${verificationSlider.value}%`);
                if (Number(verificationSlider.value) >= 95) {
                    isVerified = true;
                    verificationSlider.value = 100;
                    verificationSlider.style.setProperty('--slider-progress', '100%');
                    verification.classList.add('verified');
                    verificationLabel.innerHTML = 'Verified <b aria-hidden="true">✓</b>';
                    verificationSlider.disabled = true;
                }
            });

            verificationSlider.addEventListener('change', () => {
                if (!isVerified) {
                    verificationSlider.value = 0;
                    verificationSlider.style.setProperty('--slider-progress', '0%');
                }
            });

            if (sessionStorage.getItem('access_token')) {
                window.location.href = `${baseUrl}/dashboard`;
                return;
            }

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                alert.classList.add('d-none');

                if (!loginInput.value.trim() || !passwordInput.value) {
                    alert.textContent = 'Please enter your username/email and password.';
                    alert.classList.remove('d-none');
                    return;
                }

                if (!isVerified) {
                    alert.textContent = 'Please complete the slider verification.';
                    alert.classList.remove('d-none');
                    return;
                }

                button.disabled = true;
                spinner.classList.remove('d-none');

                try {
                    const response = await fetch(`${baseUrl}/api/auth/login`, {
                        method: 'POST',
                        headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
                        body: JSON.stringify({login: loginInput.value.trim(), password: passwordInput.value}),
                    });
                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data.message || data.errors?.login?.[0] || 'Login failed.');
                    }

                    sessionStorage.setItem('access_token', data.access_token);
                    if (rememberEmail.checked) {
                        localStorage.setItem('remembered_login', loginInput.value.trim());
                        localStorage.removeItem('remembered_login_email');
                    } else {
                        localStorage.removeItem('remembered_login');
                        localStorage.removeItem('remembered_login_email');
                    }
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
