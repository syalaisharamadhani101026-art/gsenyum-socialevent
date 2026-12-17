@extends('layouts.admin')
@section('title', $master->exists ? 'Edit Master Acara' : 'Tambah Master Acara')
@section('breadcrumb', 'Master Data / Master Acara')
@section('content')
@php
    $rows = old('costs', $master->exists ? $master->costs->map->only(['name', 'amount'])->all() : []);
    $rows = is_array($rows) ? array_values($rows) : [];
@endphp
<div class="management-heading"><div><h2>{{ $master->exists ? 'Edit Master Acara' : 'Tambah Master Acara' }}</h2><p>Profil dan biaya standar ini menjadi acuan untuk jadwal baru.</p></div><a class="text-link" href="{{ route('admin.masters.index') }}">Kembali ke daftar</a></div>
<form class="management-form master-event-form" method="POST" enctype="multipart/form-data" action="{{ $master->exists ? route('admin.masters.update', $master) : route('admin.masters.store') }}">
    @csrf @if($master->exists) @method('PUT') @endif
    <section class="panel form-section"><h3>Informasi Acara</h3><div class="form-grid">
        <x-form-field name="title" label="Judul acara" :value="$master->title" maxlength="200" required/>
        <div class="form-field"><label for="event_category_id">Kategori acara *</label><select name="event_category_id" id="event_category_id" required><option value="">Pilih kategori acara…</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('event_category_id', $master->event_category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>@error('event_category_id')<p class="field-error">{{ $message }}</p>@enderror<p class="form-help">Pilihan belum tersedia? <a class="text-link" href="{{ route('admin.categories.create') }}">Tambahkan di Kategori Acara</a>, lalu kembali ke formulir ini.</p>@if($master->exists && !$master->event_category_id)<p class="form-help">Kategori teks lama: {{ $master->category ?: '(kosong)' }}. Pilih kategori yang sesuai sebelum menyimpan.</p>@endif</div>
        <div class="span-full"><x-form-field name="description" label="Deskripsi acara" type="textarea" :value="$master->description" rows="6" maxlength="20000" required/></div>
        <div class="form-field span-full"><label for="photo">Upload foto acara</label><input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help"><p class="form-help" id="photo-help">Opsional. JPG, PNG, atau WebP, maksimal 4 MB. {{ $master->exists ? 'Tanpa upload baru, foto atau ilustrasi saat ini tetap dipertahankan.' : 'Tanpa upload, acara menggunakan ilustrasi default.' }} Pilih ulang file jika validasi gagal.</p>@error('photo')<p class="field-error">{{ $message }}</p>@enderror</div>
        @if($master->exists)<figure class="master-photo span-full"><img src="{{ asset($master->image) }}" alt="Foto saat ini untuk {{ $master->title }}" width="320" height="190"><figcaption>Foto saat ini. Foto pada jadwal lama tetap dipertahankan saat master diperbarui.</figcaption></figure>@endif
    </div></section>
    <section class="panel form-section" data-cost-editor data-next-index="{{ count($rows) }}"><div class="form-section-heading"><div><h3>Estimasi Biaya Standar</h3><p>Opsional, maksimal 50 baris. Ketik rupiah bulat; pemisah ribuan titik tampil otomatis. Contoh: 2.400.000. Tanpa desimal atau angka negatif.</p></div><button class="button outline small" type="button" data-add-cost>+ Tambah Biaya</button></div>
        <div data-cost-rows>@foreach($rows as $index => $row)<x-master-cost-row :index="$index" :row="is_array($row) ? $row : []"/>@endforeach</div>
        <p class="cost-empty muted" data-cost-empty @if(count($rows)) hidden @endif>Belum ada biaya standar. Gunakan Tambah Biaya untuk menambahkan baris.</p>
        <div class="estimate-total">Total estimasi standar <strong data-estimate-total>Rp 0</strong></div>
        <template data-cost-template><x-master-cost-row index="__INDEX__"/></template>
    </section>
    <div class="notice"><x-icon name="info"/><p>Perubahan master tidak menimpa judul, deskripsi, atau estimasi jadwal yang sudah disimpan. Estimasi ini belum menjadi realisasi pembayaran maupun jurnal.</p></div>
    <div class="form-actions"><a class="button outline" href="{{ route('admin.masters.index') }}">Batal</a><button class="button" type="submit">Simpan Master Acara</button></div>
</form>
@endsection
