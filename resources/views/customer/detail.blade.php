@extends('layouts.customer')
@section('title', $event['title'])
@section('help_context', $event['slug'])
@section('content')
<section class="container detail-page section">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">{{ __('Beranda') }}</a><span>/</span><a href="{{ route('events.index') }}">{{ __('Jelajahi Acara') }}</a><span>/</span><span>{{ __('Detail Acara') }}</span></nav>
    <div class="detail-heading"><p class="eyebrow">{{ __($event['category']) }}</p><h1>{{ $event['title'] }}</h1><x-schedule-status :status="$event['status']"/></div>
    <div class="detail-grid">
        <div class="detail-main">
            <figure class="detail-photo"><img src="{{ asset($event['image']) }}" alt="{{ $event['image_alt'] }}" width="1000" height="650"><figcaption>{{ __('Foto ilustrasi pengalaman acara.') }}</figcaption></figure>
            <div class="panel detail-description"><p class="eyebrow">{{ __('Tentang pengalaman ini') }}</p><h2>{{ __('Sebuah momen untuk dikenang') }}</h2><p class="preserve-lines">{{ $event['description'] }}</p><div class="notice detail-notice"><x-icon name="info"/><p>{{ __('Seluruh jadwal menggunakan WIB. Kursi ditahan selama :minutes menit setelah konfirmasi reservasi.', ['minutes' => config('reservations.hold_minutes')]) }}</p></div></div>
        </div>
        <aside class="panel booking-card" aria-label="Ringkasan acara">
            <p class="eyebrow">{{ __('Pengalaman Anda') }}</p><p class="detail-price">Rp{{ number_format($event['price'], 0, ',', '.') }} <span>{{ __('/ tiket') }}</span></p>
            <ul class="event-meta">
                <li><x-icon name="calendar"/><div><small>{{ __('Tanggal') }}</small>{{ \Carbon\CarbonImmutable::parse($event['date'])->locale(app()->getLocale())->translatedFormat('l, j F Y') }}</div></li>
                <li><x-icon name="clock"/><div><small>{{ __('Waktu') }}</small>{{ $event['time'] }}</div></li>
                <li><x-icon name="pin"/><div><small>{{ __('Lokasi') }}</small><a href="https://maps.google.com/?q=Grand+Senyum+Hotel+Yogyakarta" target="_blank" rel="noopener noreferrer" class="location-link" title="{{ __('Buka lokasi di Google Maps') }}">{{ $event['location'] }}</a></div></li>
                <li><x-icon name="ticket"/><div><small>{{ __('Kuota acara') }}</small>{{ __(':capacity tiket · :available tersedia', ['capacity' => $event['capacity'], 'available' => $event['available']]) }}</div></li>
            </ul>
            <x-event-availability :event="$event"/>
            <div class="reservation-plan"><x-icon name="ticket"/><div><strong>{{ __('Reservasi tanpa akun') }}</strong><p>{{ __('Pesan beberapa tiket dengan satu kontak pembeli. Pembayaran tersedia melalui Midtrans Sandbox.') }}</p></div></div>
            @if($event['status'] === 'published' && $event['available'] > 0)
                <a class="button full-width" href="{{ route('reservations.create', $event['slug']) }}">{{ __('Reservasi Sekarang') }} <x-icon name="arrow" size="18"/></a>
            @else
                <button class="button full-width" disabled>{{ $event['status'] === 'closed' ? __('Pendaftaran Ditutup') : __('Kuota Tidak Tersedia') }}</button>
            @endif
            <a class="text-link other-events" href="{{ route('events.index') }}">{{ __('Jelajahi acara lainnya') }} <x-icon name="arrow" size="18"/></a>
        </aside>
    </div>
</section>
@endsection
