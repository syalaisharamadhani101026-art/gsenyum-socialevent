@extends('layouts.customer')
@section('title', 'Ringkasan Reservasi')
@section('content')
<section class="container section reservation-page narrow-reservation">
    <p class="eyebrow">Langkah 2 dari 2 · Periksa dan konfirmasi</p><h1>Ringkasan Reservasi</h1><p class="lead">Periksa nama pemegang dan total terbaru sebelum menahan kursi Anda.</p>
    <x-reservation-errors :errors="$errors" :alerts="$alerts"/>
    <section class="panel form-section"><h2>{{ $event['title'] }}</h2><p class="summary-schedule">{{ \Carbon\CarbonImmutable::parse($event['date'])->locale('id')->translatedFormat('l, j F Y') }} · {{ $event['time'] }}<br>{{ $event['location'] }}</p>
        <dl class="reservation-facts">
            <div><dt>Pembeli</dt><dd>{{ $data['buyer_name'] }}<br>{{ $data['buyer_email'] }}<br>{{ $data['buyer_whatsapp'] }}</dd></div>
            <div><dt>Harga per tiket</dt><dd>Rp {{ number_format($unitPrice, 0, ',', '.') }}</dd></div>
            <div><dt>Jumlah tiket</dt><dd>{{ $data['quantity'] }} tiket</dd></div>
            <div><dt>Total terbaru</dt><dd><strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></dd></div>
            @if(!empty($data['special_requests']))
            <div><dt>Preferensi / Kebutuhan Khusus</dt><dd><strong>{{ $data['special_requests'] }}</strong></dd></div>
            @endif
        </dl>
        <h3 class="holder-heading">Pemegang Tiket</h3><ol class="holder-list">@foreach($data['holders'] as $holder)<li>{{ $holder }}</li>@endforeach</ol>
        <div class="notice"><x-icon name="clock"/><p>Setelah konfirmasi, kursi ditahan selama {{ config('reservations.hold_minutes') }} menit. Status pesanan adalah Menunggu Pembayaran. Lanjutkan pembayaran Sandbox dari detail reservasi. Kode tiket diterbitkan setelah pembayaran terverifikasi.</p></div>
        <form method="POST" action="{{ route('reservations.store', $token) }}" class="reservation-confirm" data-reservation-confirm>@csrf<input type="hidden" name="quote_token" value="{{ $quoteToken }}"><label class="confirmation-checkbox"><input type="checkbox" name="confirm" value="1" required><span>Saya sudah memeriksa nama pemegang, jumlah tiket, dan total Rp {{ number_format($total, 0, ',', '.') }} di atas.</span></label>
            <div class="form-actions"><a class="button outline" href="{{ route('reservations.create', ['slug' => $event['slug'], 'form' => $token]) }}">Ubah Data / Jumlah</a><button class="button" type="submit" data-confirm-reservation disabled>Konfirmasi Reservasi</button></div>
        </form>
    </section>
</section>
@endsection
