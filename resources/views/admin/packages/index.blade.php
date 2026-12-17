@extends('layouts.admin')
@section('title', 'Master Paket Banquet')
@section('breadcrumb', 'Master Data')
@section('hide-admin-title', '1')
@push('styles')<link rel="stylesheet" href="{{ asset('css/banquet.css') }}">@endpush
@section('content')
<div class="management-heading"><div><p class="eyebrow">Master Data</p><h1>Master Paket Banquet</h1><p>Harga indikatif, minimum peserta, venue, dan fasilitas yang dipakai katalog serta pengajuan baru.</p></div><a class="button" href="{{ route('admin.packages.master.create') }}">+ Tambah Paket</a></div>
<section class="panel management-table">
    @if($packages->isEmpty())
        <div class="empty-state"><h2>Belum ada paket</h2><p>Tambahkan paket untuk ditawarkan di katalog.</p></div>
    @else
        <div class="table-scroll" role="region" aria-label="Daftar Master Paket" tabindex="0"><table class="event-table banquet-table">
            <thead><tr><th>Kode</th><th>Paket</th><th>Tarif indikatif / pax</th><th>Minimal pax</th><th>Pengajuan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>@foreach($packages as $package)<tr>
                <td>{{ $package->slug }}</td><td>{{ $package->name }}</td>
                <td>Rp {{ number_format($package->price_per_pax, 0, ',', '.') }}</td><td>{{ $package->min_pax }}</td>
                <td>{{ $package->inquiries_count }}</td><td><span class="badge {{ $package->is_active ? 'open' : 'warning' }}">{{ $package->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td><div class="banquet-actions"><a class="icon-button record-action" href="{{ route('admin.packages.master.show', $package) }}" title="Lihat paket" aria-label="Lihat paket {{ $package->name }}"><x-icon name="eye" size="16"/></a><a class="icon-button record-action" href="{{ route('admin.packages.master.edit', $package) }}" title="Edit paket" aria-label="Edit paket {{ $package->name }}"><x-icon name="pencil" size="16"/></a></div></td>
            </tr>@endforeach</tbody>
        </table></div>
    @endif
</section>
<x-pagination :paginator="$packages"/>
@endsection
