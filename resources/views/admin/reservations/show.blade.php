@extends('layouts.admin')
@section('title', 'Detail Reservasi')
@section('breadcrumb')
Transaksi / <a href="{{ route('admin.schedules.index') }}">Penjualan Ticket Acara</a> / <a href="{{ $returnUrl }}">Reservasi Acara</a>
@endsection
@section('hide-admin-title', '1')
@section('content')
<div class="management-heading schedule-heading"><div><h1>Detail Reservasi</h1><p>Informasi pesanan dan nama pemegang tiket · Baca saja.</p></div><a class="text-link" href="{{ $returnUrl }}">Kembali ke Reservasi Acara</a></div>
<div id="reservation-detail" class="admin-order admin-reservation-cards"><x-reservation-details :reservation="$reservation"/>
@php($payment = $reservation->latestPayment)
<section class="panel form-section">
    <h2>Status Pembayaran</h2><dl class="reservation-facts">
        <div><dt>Status</dt><dd>{{ $payment?->statusLabel() ?? $reservation->statusLabel() }}</dd></div>
        @if($payment)
            <div><dt>Lingkungan pembayaran</dt><dd>{{ $payment->environment === 'sandbox' ? 'Sandbox / Demo' : ($payment->environment === 'production' ? 'Operasional' : 'Transaksi lama / belum diklasifikasikan') }}</dd></div>
            <div><dt>Verifikasi backend terakhir (WIB)</dt><dd>{{ $payment->verified_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') ?? 'Belum diverifikasi' }}</dd></div>
        @endif
    </dl>@unless($payment)<p class="form-help">Belum ada percobaan pembayaran.</p>@endunless
</section>
</div>
@endsection
