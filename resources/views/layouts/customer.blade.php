<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('Temukan jadwal social event, perjamuan, dan pengalaman budaya di Grand Senyum Hotel Yogyakarta.') }}">
    <title>@yield('title', __('Social Event')) — Grand Senyum Hotel Yogyakarta</title>
    <link rel="icon" href="{{ asset('images/brand/logo-grand-senyum.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/event-help.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
    <script src="{{ asset('js/event-help.js') }}" defer></script>
    @stack('styles')
</head>
<body>
<a class="skip-link" href="#main">{{ __('Lewati ke konten') }}</a>
<header class="customer-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Grand Senyum Hotel — {{ __('Beranda') }}"><img src="{{ asset('images/brand/logo-grand-senyum.png') }}" alt="Grand Senyum Hotel" width="164" height="78"></a>
        <button class="icon-button mobile-nav-toggle" data-toggle="customer-nav" aria-controls="customer-nav" aria-expanded="false" aria-label="{{ __('Buka menu navigasi') }}"><x-icon name="menu"/></button>
        <nav id="customer-nav" class="customer-nav" aria-label="{{ __('Navigasi utama') }}">
            <a href="{{ route('home') }}" @class(['active' => request()->routeIs('home')]) @if(request()->routeIs('home')) aria-current="page" @endif>{{ __('Beranda') }}</a>
            <a href="{{ route('events.index') }}" @class(['active' => request()->routeIs('events.*')]) @if(request()->routeIs('events.*')) aria-current="page" @endif>{{ __('Jelajahi Acara') }}</a>
            <a href="{{ route('packages.index') }}" @class(['active' => request()->routeIs('packages.*')]) @if(request()->routeIs('packages.*')) aria-current="page" @endif>{{ __('Paket Banquet') }}</a>
            <a href="{{ route('reservations.lookup') }}" @class(['active' => request()->routeIs('reservations.lookup*')]) @if(request()->routeIs('reservations.lookup*')) aria-current="page" @endif>{{ __('Cek Reservasi') }}</a>
            @auth
                @if(! auth()->user()->is_admin)
                    <a href="{{ route('customer.dashboard') }}" @class(['active' => request()->routeIs('customer.dashboard')])>{{ __('Dashboard Saya') }}</a>
                @endif
            @else
                <a href="{{ route('login') }}" @class(['active' => request()->routeIs('login') || request()->routeIs('register')])>{{ __('Masuk Akun') }}</a>
            @endauth
            <a href="{{ route('home') }}#bantuan" data-event-help-open aria-controls="event-help-panel" aria-expanded="false"><x-icon name="spark" size="18"/> {{ __('Chatbot AI') }}</a>
            <div class="mobile-lang">
                <span>{{ __('Bahasa') }}:</span>
                <a href="{{ route('lang.switch', 'id') }}" @class(['active' => app()->getLocale() === 'id'])>ID</a>
                <span>·</span>
                <a href="{{ route('lang.switch', 'en') }}" @class(['active' => app()->getLocale() === 'en'])>EN</a>
            </div>
            <a class="mobile-event-link" href="{{ route('events.index') }}">{{ __('Lihat Acara') }} <x-icon name="arrow" size="17"/></a>
        </nav>
        <div class="header-actions">
            <div class="lang-switch" aria-label="{{ __('Pilih bahasa') }}">
                <a href="{{ route('lang.switch', 'id') }}" @class(['active' => app()->getLocale() === 'id']) title="Bahasa Indonesia">ID</a>
                <span class="lang-sep">|</span>
                <a href="{{ route('lang.switch', 'en') }}" @class(['active' => app()->getLocale() === 'en']) title="English">EN</a>
            </div>
            <a class="button small" href="{{ route('events.index') }}">{{ __('Lihat Acara') }} <x-icon name="arrow" size="17"/></a>
        </div>
    </div>
</header>
<main id="main">@yield('content')</main>
<footer id="kontak-hotel" class="customer-footer">
    <div class="container footer-grid">
        <div class="footer-brand"><div class="footer-logo"><img src="{{ asset('images/brand/logo-grand-senyum-light.png') }}" alt="Grand Senyum Hotel" width="150" height="76" loading="lazy"></div><p>{!! __('Elegansi budaya & keramahan hangat<br>di jantung Kota Pelajar.') !!}</p><a class="address address-link" href="https://maps.google.com/?q=Grand+Senyum+Hotel+Yogyakarta" target="_blank" rel="noopener noreferrer" title="{{ __('Buka lokasi di Google Maps') }}"><x-icon name="pin"/> <span>Jl. Pangeran Diponegoro No. 27, Gowongan,<br>Jetis, Kota Yogyakarta, D.I. Yogyakarta 55232</span></a></div>
        <div><h2>{{ __('Navigasi') }}</h2><a href="{{ route('home') }}">{{ __('Beranda') }}</a><a href="{{ route('events.index') }}">{{ __('Jelajahi Acara') }}</a><a href="{{ route('packages.index') }}">{{ __('Paket Banquet') }}</a><a href="{{ route('reservations.lookup') }}">{{ __('Cek Reservasi') }}</a><a href="{{ route('login') }}">{{ __('Masuk Pelanggan') }}</a></div>
        <div><h2>{{ __('Kontak Hotel') }}</h2><div class="footer-contact"><a href="https://wa.me/6282135477676" target="_blank" rel="noopener noreferrer" title="{{ __('Chat WhatsApp CS Grand Senyum') }}"><x-icon name="whatsapp" size="16"/> <span>WhatsApp: 0821-3547-7676</span></a><a href="tel:0274566306" title="{{ __('Telepon Grand Senyum Hotel') }}"><x-icon name="phone" size="16"/> <span>{{ __('Telepon') }}: (0274) 566306</span></a><a href="mailto:grandsenyum@gmail.com" title="{{ __('Email Grand Senyum Hotel') }}"><x-icon name="mail" size="16"/> <span>grandsenyum@gmail.com</span></a></div><span class="footer-note">{{ __('Layanan reservasi dan CS 24 jam. Seluruh jadwal WIB.') }}</span></div>
    </div>
    <div class="container footer-bottom">© {{ now()->year }} Grand Senyum Hotel Yogyakarta <span>{{ __('Social Event · Pembayaran melalui Midtrans Sandbox.') }}</span></div>
</footer>
<x-event-help :context-slug="trim($__env->yieldContent('help_context'))"/>
@stack('scripts')
</body>
</html>
