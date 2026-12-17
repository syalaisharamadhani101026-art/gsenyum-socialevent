@props(['reservation'])
@php($attempt = $reservation->payments->sortByDesc('id')->first())
<section class="panel form-section payment-panel">
    <p class="eyebrow">Midtrans Sandbox</p><h2>Pembayaran Reservasi</h2>
    @if(session('payment_message'))<div class="notice" role="status"><p>{{ session('payment_message') }}</p></div>@endif
    @if($attempt)
        <dl class="reservation-facts"><div><dt>Order ID</dt><dd class="payment-order">{{ $attempt->order_id }}</dd></div><div><dt>Status pembayaran</dt><dd><strong>{{ $attempt->statusLabel() }}</strong></dd></div></dl>
        @if($attempt->problem)<p class="notice">Pembayaran memerlukan pemeriksaan ulang. Hubungi admin jika status belum dapat dipastikan.</p>@endif
    @endif
    @if($reservation->effectiveStatus() === 'pending' && ! $reservation->paid_at)
        <p>Pembayaran ini menggunakan Sandbox. Kursi tetap ditahan selama pembayaran masih mungkin diproses atau statusnya belum pasti.</p>
        <form method="POST" action="{{ route('payments.store', $reservation) }}">@csrf<button class="button" type="submit">{{ $attempt && ! $attempt->closed_at ? 'Lanjutkan Pembayaran' : 'Bayar via Midtrans Sandbox' }}</button></form>
    @elseif($reservation->status === 'confirmed')<p>Pembayaran telah diverifikasi. Nama dan kode tiket Anda tercantum di atas.</p>
    @elseif($reservation->status === 'review')<p>Pembayaran tercatat dan memerlukan tinjauan admin. Tiket belum dapat diterbitkan otomatis.</p>@endif
    @if($attempt)<form class="payment-check-action" method="POST" action="{{ route('payments.check', $reservation) }}">@csrf<button class="button outline" type="submit">Periksa Status Pembayaran</button></form>@endif
</section>
