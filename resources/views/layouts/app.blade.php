<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#176957">
    <meta name="description" content="GRC Hub — ruang kerja pelaporan, tindak lanjut, dan kepatuhan.">
    <title>@yield('title', 'Workspace') · GRC Hub</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
    <script src="{{ asset('assets/app.js') }}" defer></script>
</head>
<body>
@php
    $user = auth()->user();
    $isGrc = $user->isGrc();
    $navCounts = $navCounts ?? ['total' => 0, 'review' => 0, 'active' => 0, 'overdue' => 0];
    $scope = request('scope');
    $queryText = is_string(request('q')) ? mb_substr(request('q'), 0, 120) : '';
@endphp
<a href="#main-content" class="skip-link">Langsung ke konten utama</a>
<div class="app-shell">
    <button class="mobile-overlay" type="button" data-sidebar-close aria-label="Tutup navigasi" tabindex="-1"></button>
    <aside class="sidebar" id="main-sidebar" aria-label="Navigasi utama">
        @include('partials.brand')
        <div class="workspace-switch">
            <span class="eyebrow">WORKSPACE</span>
            <div class="role-select-wrap"><x-icon :name="$isGrc ? 'shield' : 'user'" /><strong>{{ $isGrc ? 'GRC Management' : 'Employee Portal' }}</strong></div>
            <span class="workspace-hint">{{ $isGrc ? 'Kelola risiko & tindak lanjut' : 'Laporkan & pantau temuanmu' }}</span>
        </div>
        <nav class="nav-group" aria-label="Workspace">
            <span class="eyebrow">WORKSPACE</span>
            <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><x-icon name="grid" /><span>{{ $isGrc ? 'Overview' : 'Workspace saya' }}</span></a>
            <a href="{{ route('reports.index') }}" class="nav-item {{ request()->routeIs('reports.*') && !request()->routeIs('reports.create') && !$scope ? 'active' : '' }}" @if(request()->routeIs('reports.index') && !$scope) aria-current="page" @endif><x-icon name="report" /><span>{{ $isGrc ? 'Semua laporan' : 'Laporan saya' }}</span><span class="nav-count">{{ $navCounts['total'] }}</span></a>
            @if($isGrc)
                <a href="{{ route('reports.index', ['scope' => 'review']) }}" class="nav-item {{ $scope === 'review' ? 'active' : '' }}" @if($scope === 'review') aria-current="page" @endif><x-icon name="clipboard" /><span>Perlu ditinjau</span><span class="nav-count">{{ $navCounts['review'] }}</span></a>
                <a href="{{ route('reports.index', ['scope' => 'actions']) }}" class="nav-item {{ $scope === 'actions' ? 'active' : '' }}" @if($scope === 'actions') aria-current="page" @endif><x-icon name="activity" /><span>Tindak lanjut</span><span class="nav-count">{{ $navCounts['active'] }}</span></a>
            @else
                <a href="{{ route('reports.create') }}" class="nav-item {{ request()->routeIs('reports.create') ? 'active' : '' }}" @if(request()->routeIs('reports.create')) aria-current="page" @endif><x-icon name="plus" /><span>Buat laporan</span></a>
            @endif
        </nav>
        <nav class="nav-group" aria-label="Referensi">
            <span class="eyebrow">REFERENSI</span>
            <a href="{{ route('policies.index') }}" class="nav-item {{ request()->routeIs('policies.*') ? 'active' : '' }}" @if(request()->routeIs('policies.*')) aria-current="page" @endif><x-icon name="book" /><span>Pusat kebijakan</span></a>
            @if($isGrc)
                <a href="{{ route('audit.index') }}" class="nav-item {{ request()->routeIs('audit.index') ? 'active' : '' }}" @if(request()->routeIs('audit.index')) aria-current="page" @endif><x-icon name="history" /><span>Audit trail</span></a>
            @endif
            <a href="{{ route('guide') }}" class="nav-item {{ request()->routeIs('guide') ? 'active' : '' }}" @if(request()->routeIs('guide')) aria-current="page" @endif><x-icon name="help" /><span>Panduan aplikasi</span></a>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-card">
                <x-icon name="shield" />
                <strong>Mulai dari satu laporan.</strong>
                <p>Temuan kecil hari ini membantu mencegah risiko yang lebih besar.</p>
                <a href="{{ route('reports.create') }}" class="text-link">Laporkan temuan <x-icon name="chevron" /></a>
            </div>
            <div class="user-card">
                <span class="avatar" aria-hidden="true">{{ $user->initials }}</span>
                <div><strong>{{ $user->name }}</strong><span>{{ $isGrc ? 'GRC Officer' : $user->department }}</span></div>
                <form method="POST" action="{{ route('logout') }}" class="logout-form">@csrf<button class="icon-button" type="submit" title="Keluar / ganti akun" aria-label="Keluar atau ganti akun"><x-icon name="logout" /></button></form>
            </div>
        </div>
    </aside>
    <div class="main-shell">
        <header class="topbar">
            <div class="breadcrumb">
                <button class="icon-button mobile-menu" type="button" data-sidebar-toggle aria-label="Buka navigasi" aria-controls="main-sidebar" aria-expanded="false"><x-icon name="menu" /></button>
                <span>{{ $isGrc ? 'GRC Management' : 'Employee Portal' }}</span><x-icon name="chevron" /><strong>@yield('breadcrumb', 'Workspace')</strong>
            </div>
            <div class="topbar-actions">
                <form method="GET" action="{{ route('reports.index') }}" class="search-box topbar-search" role="search">
                    @if(request()->routeIs('reports.index') && in_array($scope, ['review', 'actions'], true))<input type="hidden" name="scope" value="{{ $scope }}">@endif
                    @if(request()->routeIs('reports.index') && in_array(request('group'), ['active', 'done', 'overdue'], true))<input type="hidden" name="group" value="{{ request('group') }}">@endif
                    <label for="global-search" class="sr-only">Cari laporan</label><x-icon name="search" /><input id="global-search" class="search-input" type="search" name="q" placeholder="Cari laporan..." value="{{ $queryText }}"><button class="search-submit" type="submit" aria-label="Jalankan pencarian"><x-icon name="chevron" /></button>
                </form>
                @if(config('grc.demo'))<span class="demo-tag">DEMO</span>@endif
                <span class="topbar-separator" aria-hidden="true"></span><span class="avatar avatar-sm" aria-label="{{ $user->name }}">{{ $user->initials }}</span>
            </div>
        </header>
        <main class="main-content" id="main-content" tabindex="-1">
            @include('partials.flash')
            @yield('content')
            <footer class="footer-note"><span><strong>GRC Hub</strong> · Reporting workspace</span><span>{{ config('grc.demo') ? 'Lingkungan demo · gunakan data ilustrasi' : 'Pelaporan, tindak lanjut, dan kepatuhan' }}</span></footer>
        </main>
    </div>
</div>
</body>
</html>
