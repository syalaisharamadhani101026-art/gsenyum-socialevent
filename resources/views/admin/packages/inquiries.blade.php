@extends('layouts.admin')
@section('title', 'Pengajuan Banquet')
@section('breadcrumb', 'Transaksi')
@section('hide-admin-title', '1')
@push('styles')<link rel="stylesheet" href="{{ asset('css/banquet.css') }}">@endpush
@section('content')
<div class="management-heading"><div><p class="eyebrow">Transaksi / Banquet</p><h1>Pengajuan Banquet</h1><p>Pengajuan adalah permintaan penawaran. Deal belum menjadi pembayaran atau pendapatan.</p></div></div>
<form class="panel form-section banquet-filters" method="GET" action="{{ route('admin.packages.inquiries') }}">
    <div class="form-field"><label for="inquiry-q">Kode atau pemohon</label><input id="inquiry-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}"></div>
    <div class="form-field"><label for="inquiry-status">Status</label><select id="inquiry-status" name="status"><option value="">Semua status</option>@foreach(array_keys(\App\Models\BanquetInquiry::transitions()) as $value)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ \App\Models\BanquetInquiry::statusName($value) }}</option>@endforeach</select></div>
    <div class="form-field"><label for="inquiry-package">Paket</label><select id="inquiry-package" name="package"><option value="">Semua paket</option>@foreach($packages as $package)<option value="{{ $package->slug }}" @selected(($filters['package'] ?? '') === $package->slug)>{{ $package->name }}</option>@endforeach</select></div>
    <div class="form-field"><label for="inquiry-from">Tanggal pengajuan dari (WIB)</label><input id="inquiry-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div>
    <div class="form-field"><label for="inquiry-to">Sampai (WIB)</label><input id="inquiry-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div>
    <div class="form-actions"><button class="button small" type="submit">Terapkan</button><a class="button small outline" href="{{ route('admin.packages.inquiries') }}">Reset</a></div>
</form>
<section class="panel management-table">
    @if($inquiries->isEmpty())<div class="empty-state"><h2>Tidak ada pengajuan yang cocok</h2><p>Coba ubah filter atau tunggu pengajuan baru.</p></div>
    @else
    <div class="table-scroll" role="region" aria-label="Daftar Pengajuan Banquet" tabindex="0"><table class="event-table banquet-table">
        <thead><tr><th>Referensi</th><th>Masuk (WIB)</th><th>Paket historis</th><th>Pemohon</th><th>Rencana acara</th><th>Peserta</th><th>Estimasi indikatif</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>@foreach($inquiries as $inquiry)<tr>
            <td>{{ $inquiry->code }}</td><td>{{ $inquiry->created_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
            <td>{{ $inquiry->package_name }}</td><td>{{ $inquiry->contact_name }}</td>
            <td>{{ $inquiry->event_date->format('d/m/Y') }}</td><td>{{ $inquiry->pax }}</td>
            <td>Rp {{ number_format($inquiry->estimated_cost, 0, ',', '.') }}</td>
            <td><span class="badge {{ in_array($inquiry->status, ['deal'], true) ? 'open' : 'warning' }}">{{ $inquiry->statusLabel() }}</span></td>
            <td><a class="icon-button record-action" href="{{ route('admin.packages.inquiries.show', ['inquiry' => $inquiry] + request()->only(['status', 'package', 'q', 'from', 'to', 'page'])) }}" title="Lihat detail" aria-label="Lihat pengajuan {{ $inquiry->code }}"><x-icon name="eye" size="16"/></a></td>
        </tr>@endforeach</tbody>
    </table></div>
    @endif
</section>
<p class="form-help">{{ $inquiries->total() }} pengajuan sesuai filter.</p>
<x-pagination :paginator="$inquiries"/>
@endsection
