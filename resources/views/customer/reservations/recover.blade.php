@extends('layouts.customer')
@section('title', 'Pulihkan Reservasi')
@section('content')
<section class="container section reservation-page narrow-reservation">
    <p class="eyebrow">Pemulihan Reservasi</p><h1>Pulihkan Reservasi</h1>
    @if($valid)
        <p class="lead">Tekan konfirmasi untuk membuka reservasi yang cocok dengan email pembeli. Akses sementara berlaku satu jam.</p>
        <form method="POST" action="{{ route('reservations.recovery.consume') }}" class="panel form-section reservation-lookup-form">@csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <p>Tautan hanya dapat digunakan sekali. Membuka halaman ini belum menghabiskan tautan.</p>
            <div class="form-actions lookup-actions"><button class="button" type="submit">Konfirmasi Pemulihan</button></div>
        </form>
    @else
        <div class="panel form-section"><h2>Tautan tidak dapat digunakan</h2><p class="recovery-explanation">Tautan mungkin sudah kedaluwarsa, sudah dipakai, atau tidak valid. Minta tautan baru melalui email pembeli.</p><a class="button" href="{{ route('reservations.recovery.create') }}">Minta Tautan Baru</a></div>
    @endif
</section>
@endsection
