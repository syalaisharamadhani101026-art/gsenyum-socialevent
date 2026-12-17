@extends('layouts.customer')
@section('title', 'Detail Pengajuan Banquet')
@section('content')
<section class="container section"><div class="packages-hero"><p class="eyebrow">Riwayat Pengajuan</p><h1>{{ $inquiry->code }}</h1><p>Status: {{ $inquiry->statusLabel() }}. Harga indikatif; tanggal dan venue belum otomatis dipesan.</p></div>
<div class="panel form-section"><dl class="reservation-facts">
    <div><dt>Paket saat pengajuan</dt><dd>{{ $inquiry->package_name }}</dd></div>
    <div><dt>Venue diminta</dt><dd>{{ $inquiry->venue_name }}</dd></div>
    <div><dt>Tanggal diinginkan</dt><dd>{{ $inquiry->event_date->format('d/m/Y') }}</dd></div>
    <div><dt>Jumlah peserta</dt><dd>{{ $inquiry->pax }} pax</dd></div>
    <div><dt>Estimasi indikatif</dt><dd>Rp {{ number_format($inquiry->estimated_cost, 0, ',', '.') }}</dd></div>
    <div><dt>Tanggal pengajuan</dt><dd>{{ $inquiry->created_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</dd></div>
</dl><h2>Informasi dari tim hotel</h2><ul>@forelse($inquiry->actions as $action)<li>{{ $action->created_at->setTimezone('Asia/Jakarta')->format('d/m/Y') }}: {{ $action->customer_message }}</li>@empty<li>Belum ada pembaruan yang ditujukan kepada Anda.</li>@endforelse</ul><a class="text-link" href="{{ route('customer.dashboard') }}">Kembali ke dashboard</a></div></section>
@endsection
