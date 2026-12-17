<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Serajaya') · Serajaya</title>
    <link rel="stylesheet" href="{{ asset('css/serajaya.css') }}">
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}" defer></script>
    <script src="{{ asset('js/alerts.js') }}" defer></script>
    @auth
        <script src="{{ asset('js/sidebar.js') }}" defer></script>
    @endauth
    @stack('head')
</head>
@php($roleKey = auth()->user()?->role?->key)
<body @class(['auth-layout' => ! auth()->check(), 'workspace' => auth()->check()]) data-role="{{ $roleKey }}">
    @auth
        <button
            class="button sidebar-toggle"
            type="button"
            aria-controls="workspace-navigation"
            aria-expanded="true"
            aria-label="Ciutkan sidebar"
            title="Ciutkan sidebar"
            hidden
        >
            <span class="sidebar-chevron" aria-hidden="true"></span>
        </button>

        <header class="topbar">
            <a class="brand" href="{{ route('home') }}" aria-label="Serajaya, halaman utama">
                <span class="brand-mark">S</span>
                <span class="brand-label"><strong>serajaya</strong><small>DENIM CARE</small></span>
            </a>
            <nav class="main-nav" id="workspace-navigation" aria-label="Navigasi utama">
                @if ($roleKey === 'admin')
                    <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')]) @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif title="Dashboard">
                        <span class="nav-icon" aria-hidden="true">▦</span><span class="nav-label">Dashboard</span>
                    </a>
                    <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users.*')]) @if(request()->routeIs('admin.users.*')) aria-current="page" @endif title="Kelola Pengguna">
                        <span class="nav-icon" aria-hidden="true">♙</span><span class="nav-label">Kelola Pengguna</span>
                    </a>
                @elseif ($roleKey === 'finance')
                    <a href="{{ route('finance.index') }}" @class(['active' => request()->routeIs('finance.index', 'finance.create')]) @if(request()->routeIs('finance.index')) aria-current="page" @endif title="Dashboard">
                        <span class="nav-icon" aria-hidden="true">↗</span><span class="nav-label">Dashboard</span>
                    </a>
                    <a
                        href="{{ route('finance.history') }}"
                        @class(['active' => request()->routeIs('finance.history', 'finance.edit')])
                        @if(request()->routeIs('finance.history')) aria-current="page" @endif
                        title="Riwayat transaksi"
                    >
                        <span class="nav-icon" aria-hidden="true">◷</span>
                        <span class="nav-label">Riwayat transaksi</span>
                    </a>
                    <a href="{{ route('finance.categories.index') }}" @class(['active' => request()->routeIs('finance.categories.*')]) @if(request()->routeIs('finance.categories.*')) aria-current="page" @endif title="Setting Kategori">
                        <span class="nav-icon" aria-hidden="true">≡</span><span class="nav-label">Setting Kategori</span>
                    </a>
                @elseif ($roleKey === 'hr')
                    <a href="{{ route('hr.dashboard') }}" @class(['active' => request()->routeIs('hr.dashboard')]) @if(request()->routeIs('hr.dashboard')) aria-current="page" @endif title="Dashboard">
                        <span class="nav-icon" aria-hidden="true">▦</span>
                        <span class="nav-label">Dashboard</span>
                    </a>
                    <a href="{{ route('hr.employees.index') }}" @class(['active' => request()->routeIs('hr.employees.*')]) @if(request()->routeIs('hr.employees.index')) aria-current="page" @endif title="Data Karyawan">
                        <span class="nav-icon" aria-hidden="true">◎</span><span class="nav-label">Data Karyawan</span>
                    </a>
                    <a
                        href="{{ route('hr.payroll.index') }}"
                        @class(['active' => request()->routeIs('hr.payroll.*')])
                        @if(request()->routeIs('hr.payroll.*')) aria-current="page" @endif
                        title="Penggajian"
                    >
                        <span class="nav-icon" aria-hidden="true">▤</span>
                        <span class="nav-label">Penggajian</span>
                    </a>
                @elseif ($roleKey === 'operations')
                    <a href="{{ route('operations.dashboard') }}" class="active" aria-current="page" title="Barang & konsumen">
                        <span class="nav-icon" aria-hidden="true">▣</span><span class="nav-label">Barang & konsumen</span>
                    </a>
                @endif
            </nav>
            <div class="user-menu">
                <span class="user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <div class="user-identity">
                    <span class="user-name">{{ auth()->user()->name }}</span>
                    <span class="role-badge">{{ auth()->user()->role?->name ?? 'Akun' }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}" data-confirm-logout>
                    @csrf
                    <button class="button button-quiet button-small" type="submit" title="Keluar"><span class="nav-icon" aria-hidden="true">⇥</span><span class="nav-label">Keluar</span></button>
                </form>
            </div>
        </header>
    @endauth

    <main class="@auth page-shell @else auth-shell @endauth">
        @if (session('success') || session('status'))
            <div class="alert alert-success" role="status" data-sweet-alert="success">{{ session('success') ?? session('status') }}</div>
        @endif
        @if ($errors->any() && ! request()->routeIs('login') && ! (request()->routeIs('finance.history') && old('transaction_popup') === '1')
            && ! (request()->routeIs('hr.employees.index') && ($adding || $editing)))
            <div class="alert alert-error" role="alert" data-sweet-alert="error">
                <strong>Periksa kembali data yang dimasukkan.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
    <footer class="site-footer">Serajaya · Sistem internal jasa washing jeans</footer>
</body>
</html>
