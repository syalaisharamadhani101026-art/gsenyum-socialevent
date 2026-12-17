@extends('layouts.admin')
@section('title', $schedule->exists ? 'Edit Jadwal' : 'Tambah Jadwal')
@section('breadcrumb', 'Transaksi / Penjualan Ticket Acara')
@section('hide-admin-title', '1')
@section('content')
<div class="management-heading schedule-heading"><div><h1>{{ $schedule->exists ? 'Edit Jadwal' : 'Tambah Jadwal' }}</h1><p>{{ $schedule->exists ? 'Data dan estimasi di bawah berasal dari salinan jadwal tersimpan.' : 'Jadwal baru disimpan sebagai Draf sebelum dipublikasikan.' }}</p></div><a class="text-link" href="{{ route('admin.schedules.index') }}">Kembali ke daftar</a></div>
@unless($schedule->exists)
<form method="GET" action="{{ route('admin.schedules.create') }}" class="panel master-picker">
    <div class="form-field"><label for="master_id">Pilih Acara</label><select id="master_id" name="master_id" required><option value="">Pilih acara...</option>@foreach($masters as $master)<option value="{{ $master->id }}" @selected($selectedMaster?->id === $master->id)>{{ $master->title }}</option>@endforeach</select></div><button class="button outline" type="submit">Muat Informasi & Estimasi</button>
    @if($masters->isEmpty())<p>Belum ada master. <a class="text-link" href="{{ route('admin.masters.create') }}">Buat Master Acara</a> terlebih dahulu.</p>@endif
</form>
@endunless
@if($schedule->exists || $selectedMaster)
@php
    $snapshot = $schedule->exists ? $schedule : $selectedMaster;
    $costs = $snapshot->costs;
    $oldCosts = old('costs', []);
    $oldCosts = is_array($oldCosts) ? $oldCosts : [];
@endphp
<form method="POST" action="{{ $schedule->exists ? route('admin.schedules.update', $schedule) : route('admin.schedules.store') }}" class="management-form" data-rupiah-form>
    @csrf @if($schedule->exists) @method('PUT') @else <input type="hidden" name="event_master_id" value="{{ $selectedMaster->id }}"> @endif
    <section class="panel form-section snapshot-info"><div class="form-section-heading"><div><p class="eyebrow">{{ $schedule->exists ? 'Salinan informasi jadwal' : 'Informasi dari master terpilih' }}</p><h3>{{ $snapshot->title }}</h3></div>@if($schedule->exists)<x-schedule-status :status="$schedule->status"/>@endif</div><p class="snapshot-category">{{ $schedule->exists ? $schedule->category : $selectedMaster->categoryName() }}</p><p class="preserve-lines">{{ $snapshot->description }}</p></section>
    <section class="panel form-section"><h3>Jadwal & Tiket</h3><div class="form-grid three-columns">
        <x-form-field name="date" label="Tanggal acara" type="date" :value="$schedule->date?->format('Y-m-d')" min="1900-01-01" max="9999-12-31" required/>
        <x-form-field name="start_time" label="Jam mulai (WIB)" :value="substr((string) $schedule->start_time, 0, 5)" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" maxlength="5" placeholder="09:00" required/>
        <x-form-field name="end_time" label="Jam selesai (WIB)" :value="substr((string) $schedule->end_time, 0, 5)" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" maxlength="5" placeholder="18:30" required/>
        <div class="span-full"><x-form-field name="location" label="Lokasi" :value="$schedule->location" maxlength="200" required placeholder="Contoh: Sasana Kencana Ballroom, Lantai 2"/></div>
        @php
            $price = old('price', $schedule->price);
            $price = is_scalar($price) ? (preg_match('/^[0-9]{1,12}$/D', (string) $price) ? number_format((int) $price, 0, ',', '.') : $price) : '';
        @endphp
        <x-form-field name="price" label="Harga per tiket (Rp)" :value="$price" :use-old="false" maxlength="30" inputmode="numeric" autocomplete="off" data-rupiah-input required/>
        <x-form-field name="capacity" label="Kuota tiket" type="number" :value="$schedule->capacity" min="1" max="1000000" step="1" inputmode="numeric" required/>
    </div><p class="form-help">Gunakan jam 24 jam (HH:MM), misalnya 09:00 dan 18:30 WIB. Jam selesai harus setelah jam mulai pada tanggal yang sama. Harga dan estimasi memakai rupiah bulat dengan pemisah ribuan otomatis.</p></section>
    <section class="panel form-section" data-estimate-summary><h3>Estimasi Biaya Jadwal</h3><p class="form-help">Sesuaikan nominal untuk jadwal ini. Perubahan tidak memengaruhi master atau jadwal lain.</p>
        @forelse($costs as $index => $cost)
        @php
            $oldRow = collect($oldCosts)->first(fn ($row) => is_array($row) && isset($row['id']) && is_scalar($row['id']) && (string) $row['id'] === (string) $cost->id);
            $amount = is_array($oldRow) && array_key_exists('amount', $oldRow) ? $oldRow['amount'] : $cost->amount;
        @endphp
        <div class="schedule-cost-row"><p>{{ $cost->name }}</p><input type="hidden" name="costs[{{ $index }}][id]" value="{{ $cost->id }}">
            <div class="form-field"><label for="estimate-{{ $index }}">Estimasi (Rp)</label><input id="estimate-{{ $index }}" type="text" name="costs[{{ $index }}][amount]" value="{{ is_scalar($amount) ? (preg_match('/^[0-9]{1,12}$/D', (string) $amount) ? number_format((int) $amount, 0, ',', '.') : $amount) : '' }}" maxlength="30" required inputmode="numeric" autocomplete="off" data-estimate-amount data-rupiah-input></div>
        </div>
        @empty<p class="muted cost-empty">Tidak ada estimasi biaya pada {{ $schedule->exists ? 'salinan jadwal ini' : 'master terpilih' }}.</p>@endforelse
        <div class="estimate-total">Total estimasi jadwal <strong data-estimate-total>Rp {{ number_format($costs->sum('amount'), 0, ',', '.') }}</strong></div>
    </section>
    <div class="notice"><x-icon name="info"/><p>Estimasi bukan realisasi pembayaran dan belum masuk jurnal atau laporan keuangan. Informasi acara pada jadwal ini tetap tersimpan terpisah dari master.</p></div>
    <div class="form-actions"><a class="button outline" href="{{ route('admin.schedules.index') }}">Batal</a><button class="button" type="submit">{{ $schedule->exists ? 'Simpan Perubahan Jadwal' : 'Simpan sebagai Draf' }}</button></div>
</form>
@endif
@endsection
