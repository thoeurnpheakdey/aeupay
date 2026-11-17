<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profile | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ rtrim(request()->getBaseUrl(), '/') }}/images/favicon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="profile-page">
<nav class="navbar profile-navbar bg-dark navbar-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('dashboard') }}"><img src="{{ rtrim(request()->getBaseUrl(), '/') }}/images/aeu-logo.png" width="40" height="40" class="object-fit-contain" alt="AEU logo"><span>AEU PAYMENT GATEWAY</span></a>
        <a class="btn btn-outline-light btn-sm profile-back-button" href="{{ route('dashboard') }}">Back to Dashboard</a>
    </div>
</nav>
<main class="container py-4 py-md-5">
    <div class="row justify-content-center"><div class="col-lg-7">
        <div id="profile-alert" class="alert d-none" role="alert"></div>
        <div class="card border-0 shadow-sm"><div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="profile-photo-preview mx-auto mb-3"><img id="profile-photo" class="d-none" alt="Profile image"><span id="profile-initial">A</span></div>
                <h1 class="h4 mb-1">Profile information</h1>
                <p class="text-secondary mb-0">Update your personal information and profile image.</p>
            </div>
            <form id="profile-form" enctype="multipart/form-data">
                <div class="mb-3"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" required maxlength="255"></div>
                <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" required maxlength="255"></div>
                <div class="mb-3"><label class="form-label" for="photo">Profile image</label><input class="form-control" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"><div class="form-text">JPG, PNG or WebP, maximum 2 MB.</div></div>
                <div class="d-flex flex-wrap gap-2"><button id="save-profile" class="btn btn-primary" type="submit">Save profile</button><button id="remove-photo" class="btn btn-outline-danger d-none" type="button">Remove image</button></div>
            </form>
        </div></div>
    </div></div>
</main>
<script>
(() => {
    const baseUrl = @json(rtrim(request()->getBaseUrl(), '/')), token = sessionStorage.getItem('access_token');
    const goLogin = () => { sessionStorage.removeItem('access_token'); location.href = `${baseUrl}/login`; };
    const request = (url, options = {}) => fetch(`${baseUrl}${url}`, {...options, headers: {...options.headers, Accept: 'application/json', Authorization: `Bearer ${token}`}});
    const form = document.getElementById('profile-form'), photo = document.getElementById('profile-photo'), initial = document.getElementById('profile-initial'), remove = document.getElementById('remove-photo'), alertBox = document.getElementById('profile-alert');
    const message = (text, type = 'success') => { alertBox.className = `alert alert-${type}`; alertBox.textContent = text; };
    const render = user => {
        form.elements.name.value = user.name; form.elements.email.value = user.email; initial.textContent = user.name.charAt(0).toUpperCase();
        const hasPhoto = Boolean(user.profile_photo_url); photo.classList.toggle('d-none', !hasPhoto); initial.classList.toggle('d-none', hasPhoto); remove.classList.toggle('d-none', !hasPhoto); if (hasPhoto) photo.src = user.profile_photo_url;
    };
    if (!token) return goLogin();
    request('/api/auth/me').then(r => r.ok ? r.json() : Promise.reject()).then(render).catch(goLogin);
    form.onsubmit = async e => {
        e.preventDefault(); const button = document.getElementById('save-profile'); button.disabled = true;
        const response = await request('/api/profile', {method: 'POST', body: new FormData(form)}), data = await response.json(); button.disabled = false;
        if (!response.ok) return message(data.message || Object.values(data.errors || {}).flat()[0] || 'Unable to update profile.', 'danger');
        render(data.user); form.elements.photo.value = ''; message(data.message);
    };
    form.elements.photo.onchange = e => { const file = e.target.files[0]; if (!file) return; photo.src = URL.createObjectURL(file); photo.classList.remove('d-none'); initial.classList.add('d-none'); };
    remove.onclick = async () => { const response = await request('/api/profile/photo', {method: 'DELETE'}), data = await response.json(); if (!response.ok) return message(data.message || 'Unable to remove image.', 'danger'); render(data.user); message(data.message); };
})();
</script>
</body>
</html>
