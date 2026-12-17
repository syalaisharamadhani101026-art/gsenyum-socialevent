<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') — Admin Grand Senyum</title>
    <link rel="icon" href="{{ asset('images/brand/logo-grand-senyum.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @if(request()->routeIs('admin.reports.*', 'admin.journals.show'))<link rel="stylesheet" href="{{ asset('css/financial-reports.css') }}">@endif
    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('styles')
    @stack('scripts')
</head>
<body @class(['admin-body', 'financial-report-page' => request()->routeIs('admin.reports.*', 'admin.journals.show')])>
<a class="skip-link" href="#main">Lewati ke konten</a>
<aside id="admin-sidebar" class="admin-sidebar" aria-label="Navigasi admin">
    <div class="admin-brand"><a href="{{ route('admin.dashboard') }}"><img src="{{ asset('images/brand/logo-grand-senyum.png') }}" alt="Grand Senyum Hotel" width="166" height="84"></a><p>Social Event Admin</p></div>
    <nav class="admin-navigation">
        <p class="nav-group-title">Utama</p>
        <a href="{{ route('admin.dashboard') }}" @class(['admin-nav-link', 'active' => request()->routeIs('admin.dashboard')]) @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif><x-icon name="grid"/><span>Dashboard</span></a>
        @foreach($groups as $groupName => $modules)
            <p class="nav-group-title">{{ $groupName }}</p>
            @foreach($modules as $key => $navItem)
                <a href="{{ isset(\App\Support\AdminNavigation::ACTIVE_ROUTES[$key]) ? route(\App\Support\AdminNavigation::ACTIVE_ROUTES[$key]) : route('admin.planned', $key) }}" @class(['admin-nav-link', 'active' => ($module ?? '') === $key]) @if(($module ?? '') === $key) aria-current="page" @endif><x-icon :name="$navItem['icon']"/><span>{{ $navItem['label'] }}</span>@unless(isset(\App\Support\AdminNavigation::ACTIVE_ROUTES[$key]))<small class="planned-badge">Rencana</small>@endunless</a>
            @endforeach
        @endforeach
    </nav>
    <div class="sidebar-footer"><x-icon name="building" size="17"/><div>Grand Senyum Hotel Yogyakarta<small>Social Event · Tahap 6B</small></div></div>
</aside>
<div class="sidebar-overlay" data-close-sidebar hidden></div>
<div class="admin-shell">
    <header class="admin-header">
        <button class="icon-button sidebar-toggle" data-toggle="admin-sidebar" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Buka menu admin"><x-icon name="menu"/></button>
        <div class="admin-page-title"><p>@yield('breadcrumb', 'Beranda') <span>/</span> <span>@yield('breadcrumb-current', $__env->yieldContent('title', 'Dashboard'))</span></p>@unless($__env->hasSection('hide-admin-title'))<h1>@yield('title', 'Dashboard')</h1>@endunless</div>
        <div class="admin-user">@if(request()->routeIs('admin.dashboard'))<span class="badge demo"><x-icon name="info" size="16"/> {{ ($dashboardDemo ?? false) ? 'Data Demo' : 'Data Tercatat' }}</span>@else<span class="badge demo stage-badge">Tahap 6B</span>@endif<span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><div class="user-name"><strong>{{ auth()->user()->name }}</strong><small>Admin Social Event</small></div><form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="icon-button logout-button" title="Keluar" aria-label="Keluar dari akun admin"><x-icon name="logout"/></button></form></div>
    </header>
    <main id="main" class="admin-content">
        @if(session('status'))<div class="notice success-message" role="status"><x-icon name="check"/><p>{{ session('status') }}</p></div>@endif
        @if($errors->any())<div class="form-error-summary" role="alert" tabindex="-1"><strong>Periksa kembali isian Anda</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
</div>
</body>
</html>
