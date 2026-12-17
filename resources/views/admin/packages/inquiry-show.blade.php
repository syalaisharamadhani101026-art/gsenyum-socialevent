@extends('layouts.admin')
@section('title', 'Detail Pengajuan Banquet')
@section('breadcrumb', 'Transaksi / Pengajuan Banquet')
@section('hide-admin-title', '1')
@push('styles')<link rel="stylesheet" href="{{ asset('css/banquet.css') }}">@endpush
@section('content')
<div class="management-heading"><div><p class="eyebrow">Pengajuan Banquet</p><h1>{{ $inquiry->code }}</h1><p>{{ $inquiry->package_name }} · <span class="badge warning">{{ $inquiry->statusLabel() }}</span></p></div><a class="text-link" href="{{ route('admin.packages.inquiries', $returnQuery) }}">Kembali ke daftar</a></div>
<section class="panel form-section banquet-detail"><h2>Permintaan dan snapshot</h2><dl class="reservation-facts">
    <div><dt>Masuk (WIB)</dt><dd>{{ $inquiry->created_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }}</dd></div>
    <div><dt>Paket saat pengajuan</dt><dd>{{ $inquiry->package_name }} ({{ $inquiry->package_type }})</dd></div>
    <div><dt>Venue diminta</dt><dd>{{ $inquiry->venue_name }}</dd></div>
    <div><dt>Tanggal diinginkan</dt><dd>{{ $inquiry->event_date->format('d/m/Y') }}</dd></div>
    <div><dt>Jumlah peserta</dt><dd>{{ $inquiry->pax }} pax</dd></div>
    <div><dt>Tarif saat pengajuan</dt><dd>{{ $inquiry->package_rate === null ? 'Tidak tercatat pada data lama' : 'Rp '.number_format($inquiry->package_rate, 0, ',', '.').' / pax' }}</dd></div>
    <div><dt>Minimum saat pengajuan</dt><dd>{{ $inquiry->package_min_pax === null ? 'Tidak tercatat pada data lama' : $inquiry->package_min_pax.' pax' }}</dd></div>
    <div><dt>Estimasi indikatif</dt><dd>Rp {{ number_format($inquiry->estimated_cost, 0, ',', '.') }}</dd></div>
    <div><dt>Pemohon</dt><dd>{{ $inquiry->contact_name }} · {{ $inquiry->contact_email }} · {{ $inquiry->contact_whatsapp }}</dd></div>
</dl><p>Pengajuan tidak menahan tanggal atau venue. Harga final memerlukan konfirmasi admin.</p>
<h2>Fasilitas snapshot</h2><ul>@forelse($inquiry->package_highlights ?? [] as $highlight)<li>{{ $highlight }}</li>@empty<li>{{ $inquiry->package_rate === null ? 'Tidak tercatat pada data lama.' : 'Tidak dirinci pada paket.' }}</li>@endforelse</ul>
<h2>Kebutuhan pemohon</h2><p>{{ $inquiry->notes ?: 'Tidak ada catatan tambahan.' }}</p></section>
<section class="panel form-section banquet-review"><h2>Tindak lanjut</h2>
    <form method="POST" action="{{ route('admin.packages.inquiries.status', $inquiry) }}">@csrf
        <div class="form-field"><label for="next-status">Status</label><select id="next-status" name="status">@foreach(array_unique(array_merge([$inquiry->status], \App\Models\BanquetInquiry::transitions()[$inquiry->status] ?? [])) as $value)<option value="{{ $value }}">{{ \App\Models\BanquetInquiry::statusName($value) }}</option>@endforeach</select>@error('status')<small class="field-error">{{ $message }}</small>@enderror</div>
        <div class="form-field"><label for="internal-note">Catatan internal (tidak terlihat pelanggan)</label><textarea id="internal-note" name="internal_note" rows="3">{{ old('internal_note') }}</textarea>@error('internal_note')<small class="field-error">{{ $message }}</small>@enderror</div>
        <div class="form-field"><label for="customer-message">Informasi untuk pelanggan (opsional)</label><textarea id="customer-message" name="customer_message" rows="3">{{ old('customer_message') }}</textarea>@error('customer_message')<small class="field-error">{{ $message }}</small>@enderror</div>
        <button class="button" type="submit">Simpan Tindak Lanjut</button>
    </form>
    <div class="banquet-history"><h2>Riwayat</h2><ol>@forelse($inquiry->actions as $action)<li><strong>{{ \App\Models\BanquetInquiry::statusName($action->from_status) }} → {{ \App\Models\BanquetInquiry::statusName($action->to_status) }}</strong> · {{ $action->created_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · {{ $action->user?->name ?? 'Petugas tidak tersedia' }}<br>@if($action->internal_note)<span>Internal: {{ $action->internal_note }}</span><br>@endif @if($action->customer_message)<span>Untuk pelanggan: {{ $action->customer_message }}</span>@endif</li>@empty<li>Belum ada tindak lanjut tercatat.</li>@endforelse</ol></div>
</section>
@endsection
