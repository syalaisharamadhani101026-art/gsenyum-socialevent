@extends('layouts.customer')
@section('title', 'Pilih Reservasi')
@section('content')
<section class="container section reservation-page narrow-reservation">
    <p class="eyebrow">Pemulihan Reservasi</p><h1>Pilih Reservasi Anda</h1><p class="lead">Reservasi berikut cocok dengan email pembeli pada tautan pemulihan. Pilih pesanan untuk melihat kodenya.</p>
    @foreach($reservations as $reservation)
        <form method="POST" action="{{ route('reservations.recovery.select') }}" class="panel form-section reservation-lookup-form">@csrf
            <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">
            <div><h2>{{ $reservation->schedule->title }}</h2><p class="recovery-explanation">{{ $reservation->schedule->date->locale('id')->translatedFormat('l, j F Y') }} · {{ substr($reservation->schedule->start_time, 0, 5) }} WIB</p></div>
            <div class="form-actions lookup-actions"><button class="button" type="submit">Buka Reservasi</button></div>
        </form>
    @endforeach
    <x-pagination :paginator="$reservations"/>
</section>
@endsection
