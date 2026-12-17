@extends('layouts.customer')
@section('title', 'Pembayaran Sandbox')
@section('content')
<section class="container section reservation-page narrow-reservation">
    <p class="eyebrow">Midtrans Sandbox</p><h1>Selesaikan Pembayaran</h1>
    <p class="lead">Lingkungan pengujian. Gunakan data pembayaran Sandbox, tanpa tagihan sungguhan.</p>
    <section class="panel form-section">
        <h2>{{ $reservation->schedule->title }}</h2><p>{{ $reservation->code }} · {{ $reservation->quantity }} tiket</p>
        <p class="payment-total">Rp {{ number_format($attempt->amount, 0, ',', '.') }}</p>
        <p>Sesi pembayaran berlaku sampai {{ $attempt->page_expires_at->format('H:i') }} WIB. Status dan kode tiket ditentukan oleh pemeriksaan backend.</p>
        <div class="form-actions"><button class="button" type="button" id="snap-pay" data-snap-token="{{ $attempt->snap_token }}">Buka Midtrans Sandbox</button><a class="button outline" href="{{ route('reservations.result') }}">Kembali ke Reservasi</a></div>
        <p id="snap-message" role="status"></p>
        <form id="payment-check" method="POST" action="{{ route('payments.check', $reservation) }}">@csrf<button class="button outline" type="submit">Periksa Status Pembayaran</button></form>
        <noscript><p>Aktifkan JavaScript untuk membuka Snap, atau <a class="text-link" href="{{ $attempt->redirect_url }}" rel="noreferrer">buka halaman pembayaran Sandbox</a>. Setelah selesai, kembali dan periksa status.</p></noscript>
    </section>
</section>
<script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ $clientKey }}" defer></script>
<script src="{{ asset('js/payments.js') }}" defer></script>
@endsection
