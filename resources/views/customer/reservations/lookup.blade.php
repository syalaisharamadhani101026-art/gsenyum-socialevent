@extends('layouts.customer')
@section('title', __('Cek Reservasi'))
@section('content')
<section class="container section reservation-page narrow-reservation"><p class="eyebrow">{{ __('Cek Reservasi') }}</p><h1>{{ __('Status Reservasi Anda') }}</h1><p class="lead">{{ __('Masukkan kode reservasi atau kode tiket dan email pembeli yang digunakan saat memesan.') }}</p>
    <x-reservation-errors :errors="$errors"/>
    @if(isset($lookupError))<div class="form-error-summary" role="alert">{{ $lookupError }}</div>@endif
    @if($throttled ?? false)<div class="form-error-summary" role="alert">{{ __('Terlalu banyak pencarian. Tunggu satu menit sebelum mencoba kembali.') }}</div>@endif
    <form method="POST" action="{{ route('reservations.lookup.store') }}" class="panel form-section reservation-lookup-form" aria-label="{{ __('Cek Reservasi') }}">@csrf<div class="form-grid">
        <x-form-field name="code" :label="__('Kode reservasi atau kode tiket')" :value="$input['code'] ?? ''" maxlength="40" required :placeholder="__('Kode reservasi atau kode tiket')" autocomplete="off"/>
        <x-form-field name="email" :label="__('Email pembeli')" :value="$input['email'] ?? ''" type="email" maxlength="255" required autocomplete="email" placeholder="nama@email.com"/>
    </div><div class="form-actions lookup-actions"><button class="button" type="submit"><x-icon name="ticket" size="18"/> {{ __('Cari Reservasi') }}</button><a class="text-link" href="{{ route('reservations.recovery.create') }}">{{ __('Lupa kode reservasi?') }}</a></div></form>
    <div class="notice"><x-icon name="lock"/><p>{{ __('Kode reservasi membuka seluruh pesanan. Kode tiket hanya membuka tiket tersebut. Email harus sesuai dengan email pembeli.') }}</p></div>
</section>
@endsection
