@extends('layouts.customer')
@section('title', __('Jelajahi Acara'))
@section('content')
<section class="container catalog section">
    <p class="eyebrow">{{ __('Jelajahi acara') }}</p>
    <h1>{{ __('Social Event Terdekat') }}</h1>
    <p class="lead">{!! __('Pilih pengalaman, lihat jadwal dan kuota, lalu rencanakan momen Anda.<br>Temukan social event pilihan Grand Senyum Hotel Yogyakarta.') !!}</p>
    <div class="catalog-toolbar">
        <form method="GET" action="{{ route('events.index') }}" role="search" class="search-form">
            <label class="sr-only" for="event-search">{{ __('Cari judul acara') }}</label>
            <div class="search-input"><x-icon name="search"/><input id="event-search" name="q" type="search" maxlength="150" placeholder="{{ __('Cari berdasarkan judul acara...') }}" value="{{ $query }}"></div>
            <button class="button" type="submit">{{ __('Cari') }}</button>
        </form>
        <p>{{ $events->total() }} {{ __('acara ditemukan') }}</p>
    </div>
    @error('q')<p class="field-error" role="alert">{{ __('Pencarian harus berupa teks maksimal 150 karakter.') }}</p>@enderror
    @if($events->isEmpty())
        <div class="empty-state panel"><span class="icon-tile"><x-icon name="search" size="28"/></span><h2>{{ $query === '' ? __('Belum ada acara yang bisa dipesan bulan ini.') : __('Acara belum ditemukan') }}</h2><p>{{ $query === '' ? __('Silakan kembali untuk melihat jadwal bulan ini yang masih menerima reservasi.') : __('Tidak ada acara yang bisa dipesan bulan ini yang cocok dengan pencarian Anda. Coba kata kunci lain.') }}</p>@if($query !== '')<a class="button" href="{{ route('events.index') }}">{{ __('Tampilkan Semua Acara') }}</a>@endif</div>
    @else
        <div class="event-grid">@foreach($events as $event)<x-event-card :event="$event"/>@endforeach</div>
    @endif
    <x-pagination :paginator="$events"/>
    <div class="catalog-note"><x-icon name="info"/><p>{{ __('Kursi tersedia diperbarui sesuai reservasi aktif. Pembayaran tersedia melalui Midtrans Sandbox.') }}</p></div>
</section>
@endsection
