@extends('layouts.admin')
@section('title', $package->name)
@section('breadcrumb', 'Master Data / Master Paket Banquet')
@section('hide-admin-title', '1')
@push('styles')<link rel="stylesheet" href="{{ asset('css/banquet.css') }}">@endpush
@section('content')
<div class="management-heading"><div><p class="eyebrow">Master Paket Banquet</p><h1>{{ $package->name }}</h1><p>{{ $package->category }} · {{ $package->slug }}</p></div><a class="text-link" href="{{ route('admin.packages.master.index') }}">Kembali ke daftar</a></div>
<section class="panel form-section banquet-detail"><dl class="reservation-facts">
    <div><dt>Status</dt><dd><span class="badge {{ $package->is_active ? 'open' : 'warning' }}">{{ $package->is_active ? 'Aktif' : 'Nonaktif' }}</span></dd></div>
    <div><dt>Tarif indikatif</dt><dd>Rp {{ number_format($package->price_per_pax, 0, ',', '.') }} / pax</dd></div>
    <div><dt>Minimal peserta</dt><dd>{{ $package->min_pax }} pax</dd></div>
    <div><dt>Jumlah pengajuan</dt><dd>{{ $package->inquiries_count }}</dd></div>
</dl><p>{{ $package->description }}</p><h2>Pilihan venue</h2><ul>@foreach($package->venues as $venue)<li>{{ $venue }}</li>@endforeach</ul><h2>Fasilitas termasuk</h2><ul>@forelse($package->highlights as $highlight)<li>{{ $highlight }}</li>@empty<li>Belum dirinci; konfirmasi pada penawaran.</li>@endforelse</ul>
<div class="form-actions"><a class="button" href="{{ route('admin.packages.master.edit', $package) }}">Edit Paket</a><form method="POST" action="{{ route('admin.packages.master.status', $package) }}" data-confirm-title="{{ $package->is_active ? 'Nonaktifkan paket?' : 'Aktifkan paket?' }}" data-confirm-message="Riwayat pengajuan tetap tersimpan.">@csrf @method('PATCH')<button class="button outline" type="submit">{{ $package->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form></div>
</section>
@endsection
