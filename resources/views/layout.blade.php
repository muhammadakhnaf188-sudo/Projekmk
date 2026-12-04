<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PassGo Backoffice')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            --page: #f3f7f5;
            --sidebar: #ffffff;
            --surface: #ffffff;
            --surface-raised: #f3f8f5;
            --border: #e1ebe5;
            --gold: #07513f;
            --gold-soft: #a8e8ce;
            --muted: #718078;
            --text: #18372e;
        }
        body { min-height: 100vh; background: var(--page); color: var(--text); font-size: .92rem; }
        .app-sidebar { position: fixed; inset: 0 auto 0 0; z-index: 1030; width: 218px; overflow-y: auto; padding: 22px 14px; background: var(--sidebar); border-right: 1px solid var(--border); }
        .brand { display: block; padding: 0 8px 22px; color: var(--text); text-decoration: none; }
        .brand strong { display: block; font-size: 1.15rem; letter-spacing: .04em; }
        .brand span { color: var(--muted); font-size: .68rem; letter-spacing: .06em; text-transform: uppercase; }
        .nav-caption { margin: 15px 8px 7px; color: #84938c; font-size: .62rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        .side-link { display: flex; align-items: center; gap: 10px; padding: 9px 10px; margin: 2px 0; border-radius: 8px; color: #53685f; font-size: .82rem; text-decoration: none; transition: background .15s, color .15s; }
        .side-link i { width: 16px; color: #7b8f86; }
        .side-link:hover { color: var(--gold); background: #eff8f3; }
        .side-link.active { color: var(--gold); background: #e4f4ec; }
        .side-link.active i { color: var(--gold); }
        .app-main { min-height: 100vh; margin-left: 218px; }
        .topbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; min-height: 76px; padding: 14px 28px; border-bottom: 1px solid var(--border); }
        .breadcrumb-label { margin-bottom: 2px; color: var(--muted); font-size: .68rem; text-transform: uppercase; }
        .page-title { margin: 0; font-size: 1.22rem; font-weight: 700; }
        .topbar-user { display: flex; align-items: center; gap: 10px; }
        .demo-pill { padding: 4px 8px; border-radius: 5px; background: #e4f4ec; color: var(--gold); font-size: .63rem; font-weight: 700; }
        .avatar { display: grid; width: 34px; height: 34px; place-items: center; border-radius: 50%; background: #e4f4ec; color: var(--gold); }
        .user-name { font-size: .78rem; font-weight: 600; }
        .user-role { color: var(--muted); font-size: .68rem; }
        .content-wrap { padding: 22px 28px 36px; }
        .panel, .stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: 13px; }
        .panel { padding: 18px; }
        .section-kicker { color: var(--gold); font-size: .62rem; font-weight: 700; letter-spacing: .13em; text-transform: uppercase; }
        .text-secondary, .text-muted { color: var(--muted) !important; }
        .btn-primary { --bs-btn-color: #ffffff; --bs-btn-bg: var(--gold); --bs-btn-border-color: var(--gold); --bs-btn-hover-color: #ffffff; --bs-btn-hover-bg: #0b6751; --bs-btn-hover-border-color: #0b6751; --bs-btn-active-bg: var(--gold); --bs-btn-active-border-color: var(--gold); font-weight: 600; }
        .btn-outline-secondary { --bs-btn-color: #50665d; --bs-btn-border-color: var(--border); --bs-btn-hover-bg: var(--surface-raised); --bs-btn-hover-border-color: #c5d8ce; --bs-btn-hover-color: var(--text); }
        .form-control, .form-select { background: #ffffff; border-color: var(--border); color: var(--text); }
        .form-control:focus, .form-select:focus { background: #ffffff; border-color: var(--gold); color: var(--text); box-shadow: 0 0 0 .2rem #07513f22; }
        .form-control::placeholder { color: #84938c; }
        .table { --bs-table-color: #29483d; --bs-table-bg: transparent; --bs-table-border-color: var(--border); --bs-table-striped-bg: #f6f9f7; --bs-table-striped-color: #29483d; --bs-table-hover-bg: #edf6f1; --bs-table-hover-color: var(--text); margin-bottom: 0; }
        .table thead th { color: #718078; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; }
        .alert-success { --bs-alert-color: #07513f; --bs-alert-bg: #e6f5ed; --bs-alert-border-color: #b7dfca; }
        .alert-danger { --bs-alert-color: #ffb4b4; --bs-alert-bg: #301a1c; --bs-alert-border-color: #603034; }
        .mobile-menu { border-color: var(--border); color: var(--text); }
        @media (max-width: 991.98px) {
            .offcanvas-lg { --bs-offcanvas-width: 255px; background: var(--sidebar); }
            .app-main { margin-left: 0; }
            .topbar { min-height: 68px; padding: 12px 18px; }
            .content-wrap { padding: 18px; }
        }
        @media (max-width: 575.98px) {
            .demo-pill, .user-role { display: none; }
            .page-title { font-size: 1rem; }
            .content-wrap { padding: 14px; }
        }
    </style>
</head>
<body>
<div class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
    <a class="brand" href="{{ route('admin.dashboard') }}">
        <strong id="adminSidebarLabel">PASSGO</strong>
        <span>Back Office Admin</span>
    </a>
    <nav aria-label="Navigasi utama">
        <div class="nav-caption">Menu utama</div>
        <a class="side-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-grid"></i>Dashboard</a>

        <div class="nav-caption">Transaksi &amp; layanan</div>
        @foreach (['pesanan' => ['Pesanan', 'ticket-perforated'], 'pickup-hub' => ['Titik Pickup', 'geo-alt']] as $slug => [$name, $icon])
            <a class="side-link {{ request()->route('module') === $slug ? 'active' : '' }}" href="{{ route('admin.module', $slug) }}"><i class="bi bi-{{ $icon }}"></i>{{ $name }}</a>
        @endforeach

        <div class="nav-caption">Konten &amp; katalog</div>
        @foreach (['wisata' => ['Lokasi Wisata', 'map'], 'paket-tiket' => ['Produk Tiket', 'ticket-perforated'], 'oleh-oleh' => ['Produk Oleh-Oleh', 'bag'], 'produk' => ['Semua Produk', 'box-seam']] as $slug => [$name, $icon])
            <a class="side-link {{ request()->route('module') === $slug ? 'active' : '' }}" href="{{ route('admin.module', $slug) }}"><i class="bi bi-{{ $icon }}"></i>{{ $name }}</a>
        @endforeach

        <div class="nav-caption">Trips &amp; budget</div>
        @foreach (['paket-anggaran' => ['Paket Anggaran', 'wallet2'], 'lokasi-paket' => ['Lokasi Paket', 'map'], 'group-trip' => ['Grup Perjalanan', 'people'], 'trip-anggota' => ['Anggota Grup', 'person-lines-fill'], 'pengeluaran-trip' => ['Pengeluaran', 'receipt'], 'tagihan-anggota' => ['Rincian Patungan', 'people']] as $slug => [$name, $icon])
            <a class="side-link {{ request()->route('module') === $slug ? 'active' : '' }}" href="{{ route('admin.module', $slug) }}"><i class="bi bi-{{ $icon }}"></i>{{ $name }}</a>
        @endforeach

        <div class="nav-caption">Pelanggan</div>
        @foreach (['pengguna' => ['Pengguna', 'person']] as $slug => [$name, $icon])
            <a class="side-link {{ request()->route('module') === $slug ? 'active' : '' }}" href="{{ route('admin.module', $slug) }}"><i class="bi bi-{{ $icon }}"></i>{{ $name }}</a>
        @endforeach
    </nav>
</div>

<main class="app-main">
    <header class="topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-sm mobile-menu d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Buka menu"><i class="bi bi-list fs-5"></i></button>
            <div>
                <div class="breadcrumb-label">PassGo / Admin Panel</div>
                <h1 class="page-title">@yield('page-title', 'Dashboard Overview')</h1>
            </div>
        </div>
        <div class="topbar-user">
            <span class="avatar"><i class="bi bi-person-fill"></i></span>
            <div class="d-none d-sm-block">
                <div class="user-name">Administrator</div>
                <div class="user-role">Super Admin</div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="ms-1">
                @csrf
                <button class="btn btn-sm btn-outline-secondary" type="submit" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></button>
            </form>
        </div>
    </header>
    <section class="content-wrap">
        @yield('content')
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
