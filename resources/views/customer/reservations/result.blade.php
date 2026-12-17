@extends('layouts.customer')
@section('title', 'Detail Reservasi')
@section('content')
<section class="container section reservation-page narrow-reservation"><p class="eyebrow">Reservasi Anda</p><h1>Detail Reservasi</h1><p class="lead">Simpan kode reservasi dan email pembeli untuk memeriksa pesanan kembali.</p>
    <x-reservation-details :reservation="$reservation" :download-tickets="true"/>
    <x-payment-panel :reservation="$reservation"/>
    <div class="form-actions"><a class="button outline" href="{{ route('reservations.lookup') }}">Cek Reservasi Lain</a><a class="button" href="{{ route('events.index') }}">Jelajahi Acara</a></div>
</section>
@endsection
