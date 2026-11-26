<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ rtrim(request()->getBaseUrl(), '/') }}/images/favicon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="admin-shell">
    <header class="admin-topbar d-flex align-items-center">
        <a class="brand d-flex align-items-center gap-2 text-white text-decoration-none" href="{{ route('dashboard') }}">
            <img class="navbar-brand-logo" src="{{ rtrim(request()->getBaseUrl(), '/') }}/images/aeu-logo.png" alt="Asia Euro University logo">
            <span>AEU PAYMENT GATEWAY</span>
        </a>
        <button id="sidebar-toggle" class="topbar-icon ms-2" aria-label="Toggle sidebar" aria-expanded="true"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
        <div class="ms-auto d-flex align-items-center gap-1 pe-3">
            <button id="theme-toggle" class="topbar-icon theme-toggle" type="button" title="Switch to dark mode" aria-label="Switch to dark mode" aria-pressed="false">
                <svg class="theme-icon-moon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8Z"/></svg>
                <svg class="theme-icon-sun" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/></svg>
            </button>
            <button class="topbar-icon position-relative" title="Notifications"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><span class="position-absolute top-0 end-0 badge rounded-pill bg-dark">2</span></button>
            <div class="dropdown ms-2">
                <button class="navbar-profile-button" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Open profile information">
                    <span id="profile-avatar" class="navbar-profile-avatar">A</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end profile-dropdown p-0 border-0 shadow">
                    <div class="profile-dropdown-header">
                        <span id="dropdown-avatar" class="navbar-profile-avatar navbar-profile-avatar-lg">A</span>
                        <div class="min-w-0">
                            <div id="navbar-name" class="fw-bold text-truncate">Administrator</div>
                            <div id="navbar-email" class="small opacity-75 text-truncate">admin@payment.local</div>
                        </div>
                    </div>
                    <div class="p-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary small">Role</span><span class="badge bg-primary">Administrator</span>
                        </div>
                        <a class="btn btn-outline-primary btn-sm w-100 mb-2" href="{{ route('profile') }}">Profile information</a>
                        <button id="logout-button" class="btn btn-outline-danger btn-sm w-100" type="button">Logout</button>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div id="sidebar-backdrop" class="sidebar-backdrop"></div>
    <aside id="sidebar" class="admin-sidebar">
        <nav class="admin-nav">
            <a class="nav-link active" href="{{ route('dashboard') }}"><svg fill="currentColor" viewBox="0 0 24 24"><path d="m3 11 9-8 9 8v10h-6v-6H9v6H3V11Z"/></svg><span class="nav-text">Dashboard</span></a>
            <a class="nav-link submenu-toggle" data-bs-toggle="collapse" href="#payment-menu"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 3h14v18l-3-2-4 2-4-2-3 2V3Z"/></svg><span class="nav-text">Payment</span><span class="nav-expand ms-auto">›</span></a>
            <div class="collapse sidebar-submenu" id="payment-menu"><a href="{{ route('payment-orders') }}">Payment Orders</a><a href="{{ route('payment-orders', ['section' => 'khqr']) }}">KHQR Output</a><a href="{{ route('payment-orders', ['payment_type' => 'leave_request']) }}">Student Permission</a><a href="{{ route('payment-orders', ['payment_type' => 'parking']) }}">Parking</a></div>
            <a class="nav-link submenu-toggle" data-bs-toggle="collapse" href="#report-menu"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 20V9M10 20V4M16 20v-7M22 20H2"/></svg><span class="nav-text">Reports</span><span class="nav-expand ms-auto">›</span></a>
            <div class="collapse sidebar-submenu" id="report-menu"><a href="{{ route('reports') }}">All Payments</a><a href="{{ route('reports', ['status' => 'draft']) }}">Draft</a><a href="{{ route('reports', ['status' => 'pending']) }}">Pending</a><a href="{{ route('reports', ['status' => 'expired']) }}">Expired / Cancelled</a><a href="{{ route('reports', ['status' => 'success']) }}">Success</a><a href="{{ route('reports', ['focus' => 'student']) }}">Student</a><a href="{{ route('reports', ['focus' => 'revenue']) }}">Revenue Stream</a></div>
            <a class="nav-link submenu-toggle" data-bs-toggle="collapse" href="#setting-menu"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 1 1-7-7 7 7 0 0 1 7 7Z"/></svg><span class="nav-text">Settings</span><span class="nav-expand ms-auto">›</span></a>
            <div class="collapse sidebar-submenu" id="setting-menu"><a href="{{ route('settings.payway') }}">PayWay Link</a><a href="{{ route('settings.integrations') }}">API Integrations</a><a href="{{ route('settings.telegram') }}">Telegram Bot</a></div>
        </nav>
    </aside>

    <main class="admin-main"><div class="admin-content">
        <div id="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>
        <div id="dashboard-content" class="d-none">
            <p class="page-kicker">Dashboard</p>
            <div class="row g-3 mb-3">
                <div class="col-sm-6 col-xl-3"><div class="metric-tile tile-pink"><span class="metric-icon"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h10M4 12h10M4 18h7M17 15l2 2 4-5"/></svg></span><div class="metric-label">Total orders</div><div id="total-orders" class="metric-value">0</div></div></div>
                <div class="col-sm-6 col-xl-3"><div class="metric-tile tile-cyan"><span class="metric-icon"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9.5 9a2.5 2.5 0 1 1 3 2.5c-.5.2-.5.7-.5 1.5M12 17h.01"/></svg></span><div class="metric-label">Pending orders</div><div id="pending-orders" class="metric-value">0</div></div></div>
                <div class="col-sm-6 col-xl-3"><div class="metric-tile tile-green"><span class="metric-icon"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 5h16v12H8l-4 3V5Z"/><path d="m8 11 2 2 5-5"/></svg></span><div class="metric-label">Success payments</div><div id="success-orders" class="metric-value">0</div></div></div>
                <div class="col-sm-6 col-xl-3"><div class="metric-tile tile-orange"><span class="metric-icon"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a5 5 0 0 1 10 0v2M17 8v6M14 11h6"/></svg></span><div class="metric-label">Revenue USD</div><div id="total-revenue" class="metric-value">$0.00</div></div></div>
            </div>

            <section class="material-card mb-3" id="reports"><div class="card-titlebar"><h2>Payment activity</h2><div class="ms-auto small text-secondary">REAL TIME &nbsp; <span class="badge bg-info">ON</span></div></div><div class="chart-wrap"><div class="chart-grid"></div><svg class="chart-svg" viewBox="0 0 1000 210" preserveAspectRatio="none"><defs><linearGradient id="area" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#17b8c9" stop-opacity=".5"/><stop offset="1" stop-color="#17b8c9" stop-opacity=".08"/></linearGradient></defs><path d="M0 170 L45 145 L85 128 L125 135 L165 112 L205 150 L250 142 L295 166 L340 158 L385 120 L425 148 L465 135 L505 98 L545 138 L585 145 L625 122 L665 138 L705 104 L745 112 L785 86 L825 96 L865 68 L905 84 L945 62 L1000 85 L1000 210 L0 210Z" fill="url(#area)"/><path d="M0 170 L45 145 L85 128 L125 135 L165 112 L205 150 L250 142 L295 166 L340 158 L385 120 L425 148 L465 135 L505 98 L545 138 L585 145 L625 122 L665 138 L705 104 L745 112 L785 86 L825 96 L865 68 L905 84 L945 62 L1000 85" fill="none" stroke="#08aebf" stroke-width="2"/></svg></div></section>

            <div class="row g-3 mb-3">
                <div class="col-lg-4"><div class="trend-card trend-pink"><h3>Revenue stream</h3><svg width="100%" height="62" viewBox="0 0 300 60" preserveAspectRatio="none"><path d="M0 8 38 24 72 46 108 30 142 51 176 16 210 40 246 8 278 35 300 18" fill="none" stroke="#fff" stroke-width="2"/></svg><div class="mini-list"><div><span>Today</span><strong id="today-revenue">$0.00</strong></div><div><span>Currency</span><strong>USD / KHR</strong></div></div></div></div>
                <div class="col-lg-4"><div class="trend-card trend-cyan"><h3>Payment types</h3><div class="mini-list mt-4"><div><span>#parking</span><strong>Active</strong></div><div><span>#leave_request</span><strong>Active</strong></div><div><span>#khqr</span><strong>Enabled</strong></div><div><span>#aba_payway</span><strong>Ready</strong></div></div></div></div>
                <div class="col-lg-4"><div class="trend-card trend-teal"><h3>Order status</h3><div class="mini-list mt-4"><div><span>SUCCESS</span><strong id="status-success">0 orders</strong></div><div><span>PENDING</span><strong id="status-pending">0 orders</strong></div><div><span>DRAFT</span><strong id="status-draft">0 orders</strong></div><div><span>EXPIRED</span><strong id="status-expired">0 orders</strong></div></div></div></div>
            </div>

            <div class="row g-3" id="orders">
                <div class="col-xl-8"><section class="material-card"><div class="card-titlebar"><h2>Recent payment orders</h2><span class="ms-auto text-secondary">⋮</span></div><div class="table-responsive"><table class="table table-hover align-middle mb-0 transaction-table"><thead><tr><th class="ps-3">#</th><th>Payment type</th><th>Status</th><th>Currency</th><th>Amount</th><th>Created</th></tr></thead><tbody id="orders-body"><tr><td colspan="6" class="text-center py-4 text-secondary">No payment orders yet</td></tr></tbody></table></div></section></div>
                <div class="col-xl-4"><section class="material-card h-100" id="khqr"><div class="card-titlebar"><h2>Payment method usage</h2><span class="ms-auto text-secondary">⋮</span></div><div class="donut"></div><div class="d-flex justify-content-center gap-3 small pb-3"><span><i class="bg-primary d-inline-block rounded-circle me-1" style="width:8px;height:8px"></i>KHQR</span><span><i class="bg-info d-inline-block rounded-circle me-1" style="width:8px;height:8px"></i>PayWay</span></div></section></div>
            </div>
        </div>
    </div></main>
</div>

<script>
(() => {
    const baseUrl = @json(rtrim(request()->getBaseUrl(), '/')), token = sessionStorage.getItem('access_token');
    const sidebar = document.getElementById('sidebar'), backdrop = document.getElementById('sidebar-backdrop');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const desktopSidebar = window.matchMedia('(min-width: 992px)');
    const goLogin = () => { sessionStorage.removeItem('access_token'); location.href = `${baseUrl}/login`; };
    const api = (url, options = {}) => fetch(`${baseUrl}${url}`, {...options, headers: {...options.headers, Accept: 'application/json', Authorization: `Bearer ${token}`}});
    const closeMenu = () => { sidebar.classList.remove('show'); backdrop.classList.remove('show'); };
    if (desktopSidebar.matches && localStorage.getItem('sidebar_collapsed') === 'true') document.body.classList.add('sidebar-collapsed');
    sidebarToggle.onclick = () => {
        if (desktopSidebar.matches) {
            document.body.classList.toggle('sidebar-collapsed');
            const collapsed = document.body.classList.contains('sidebar-collapsed');
            localStorage.setItem('sidebar_collapsed', collapsed ? 'true' : 'false');
            sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        } else {
            const open = sidebar.classList.toggle('show');
            backdrop.classList.toggle('show', open);
            sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    };
    desktopSidebar.addEventListener('change', () => { closeMenu(); document.body.classList.toggle('sidebar-collapsed', desktopSidebar.matches && localStorage.getItem('sidebar_collapsed') === 'true'); });
    backdrop.onclick = closeMenu;
    sidebar.querySelectorAll('.sidebar-submenu a, .admin-nav > .nav-link:not(.submenu-toggle)').forEach(link => link.addEventListener('click', closeMenu));
    if (!token) return goLogin();

    Promise.all([api('/api/auth/me'), api('/api/reports/summary'), api('/api/payment-orders?per_page=5')]).then(async ([u, r, o]) => {
        if (!u.ok) throw new Error(); const user = await u.json(), report = r.ok ? await r.json() : {}, orders = o.ok ? await o.json() : {data: []};
        document.getElementById('navbar-name').textContent = user.name; document.getElementById('navbar-email').textContent = user.email;
        ['profile-avatar','dropdown-avatar'].forEach(id => { const avatar=document.getElementById(id); avatar.textContent=''; if(user.profile_photo_url){const img=document.createElement('img');img.src=user.profile_photo_url;img.alt=user.name;avatar.appendChild(img)}else avatar.textContent=user.name.charAt(0).toUpperCase(); });
        const status = report.by_status || {}, usd = Number(report.revenue?.USD || 0);
        document.getElementById('total-orders').textContent = report.total_orders || 0; document.getElementById('pending-orders').textContent = status.pending || 0; document.getElementById('success-orders').textContent = status.success || 0;
        document.getElementById('total-revenue').textContent = `$${usd.toLocaleString(undefined, {minimumFractionDigits: 2})}`; document.getElementById('today-revenue').textContent = `$${usd.toLocaleString(undefined, {minimumFractionDigits: 2})}`;
        ['success','pending','draft','expired'].forEach(s => document.getElementById(`status-${s}`).textContent = `${status[s] || 0} orders`);
        if (orders.data?.length) document.getElementById('orders-body').innerHTML = orders.data.map((x,i) => `<tr><td class="ps-3">${i+1}</td><td>${x.payment_type.replace('_',' ')}</td><td><span class="status-pill status-${['success','pending','draft'].includes(x.status)?x.status:'draft'}">${x.status}</span></td><td>${x.currency}</td><td>${Number(x.amount).toLocaleString()}</td><td>${new Date(x.created_at).toLocaleDateString()}</td></tr>`).join('');
        document.getElementById('loading').classList.add('d-none'); document.getElementById('dashboard-content').classList.remove('d-none');
    }).catch(goLogin);
    document.getElementById('logout-button').onclick = async () => { try { await api('/api/auth/logout', {method:'POST'}); } finally { goLogin(); } };
})();
</script>
</body></html>
