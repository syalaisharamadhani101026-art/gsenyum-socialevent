@extends('layouts.customer')
@section('title', 'Lupa Kode Reservasi')
@section('content')
<section class="container section reservation-page narrow-reservation">
    <p class="eyebrow">Cek Reservasi</p><h1>Lupa Kode Reservasi?</h1><p class="lead">Masukkan email pembeli yang digunakan saat memesan. Tautan pemulihan berlaku 15 menit.</p>
    <x-reservation-errors :errors="$errors"/>
    @if($submitted ?? false)<div class="notice" role="status"><x-icon name="info"/><p>{{ \App\Support\ReservationRecoveryAccess::RESPONSE }}</p></div>@endif
    <form method="POST" action="{{ route('reservations.recovery.store') }}" class="panel form-section reservation-lookup-form">@csrf
        <x-form-field name="email" label="Email pembeli" type="email" maxlength="255" autocomplete="email" required placeholder="nama@email.com"/>
        <div class="form-actions lookup-actions"><button class="button" type="submit">Kirim Tautan Pemulihan</button><a class="text-link" href="{{ route('reservations.lookup') }}">Kembali ke Cek Reservasi</a></div>
    </form>
    <div class="notice"><x-icon name="lock"/><p>Jika tidak dapat mengakses email pembeli, hubungi petugas Grand Senyum Hotel untuk verifikasi manual. <a class="text-link" href="{{ route('home') }}#kontak-hotel">Lihat alamat hotel</a>.</p></div>
</section>
@endsection
