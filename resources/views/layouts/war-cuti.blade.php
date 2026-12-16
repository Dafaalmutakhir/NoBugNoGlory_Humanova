<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'War Cuti') · HUMANOVA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="humanova-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('war-cuti.index') }}" aria-label="Humanova War Cuti">
            <span class="brand-mark">H</span>
            <span class="brand-copy">
                <strong>HUMANOVA</strong>
                <small>PEOPLE & CULTURE</small>
            </span>
        </a>

        <div class="sidebar-section-label">MENU UTAMA</div>
        <a class="sidebar-link {{ request()->routeIs('war-cuti.*') ? 'is-active' : '' }}" href="{{ route('war-cuti.index') }}">
            <span class="sidebar-link-icon" aria-hidden="true">▦</span>
            <span>War Cuti</span>
        </a>
        @auth
            <a class="sidebar-link {{ request()->routeIs('war-cuti.method.*') ? 'is-active' : '' }}" href="{{ route('war-cuti.method.create') }}">
                <span class="sidebar-link-icon" aria-hidden="true">⇄</span>
                <span>Pilih metode</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('war-cuti.comparison') ? 'is-active' : '' }}" href="{{ route('war-cuti.comparison') }}">
                <span class="sidebar-link-icon" aria-hidden="true">▤</span>
                <span>Perbandingan</span>
            </a>
        @endauth

        <div class="sidebar-bottom">
            <div class="sidebar-note">
                <span class="online-dot"></span>
                <span>Portal karyawan Humanova</span>
            </div>
            @auth
                <div class="sidebar-user">
                    <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <span class="sidebar-user-copy">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->role === 'participant' ? 'Peserta War Cuti' : 'Karyawan' }}</small>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="logout-button" type="submit" aria-label="Keluar" title="Keluar">↗</button>
                    </form>
                </div>
            @endauth
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <span class="eyebrow">HUMANOVA — WAR CUTI</span>
                <p>Simulasi concurrency control untuk pengajuan cuti.</p>
            </div>
            @auth
                <div class="topbar-user">
                    <span class="topbar-greeting">Halo,</span>
                    <strong>{{ auth()->user()->name }}</strong>
                    <span class="avatar avatar-small">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                </div>
            @else
                <a class="topbar-login" href="{{ route('login') }}">Masuk ke akun <span aria-hidden="true">→</span></a>
            @endauth
        </header>

        <div class="page-content">
            @yield('content')
        </div>

        <footer class="page-footer">
            <span>© {{ now()->year }} HUMANOVA</span>
            <span>Built for people, powered by care.</span>
        </footer>
    </main>
</body>
</html>
