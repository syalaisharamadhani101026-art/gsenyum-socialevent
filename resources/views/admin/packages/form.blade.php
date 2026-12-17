@extends('layouts.admin')
@section('title', $package->exists ? 'Edit Master Paket' : 'Tambah Master Paket')
@section('breadcrumb', 'Master Data / Master Paket Banquet')
@section('hide-admin-title', '1')
@push('styles')<link rel="stylesheet" href="{{ asset('css/banquet.css') }}">@endpush
@section('content')
<div class="management-heading"><div><p class="eyebrow">Master Data</p><h1>{{ $package->exists ? 'Edit Master Paket' : 'Tambah Master Paket' }}</h1><p>Perubahan berlaku untuk pengajuan baru. Snapshot pengajuan lama tetap tersimpan.</p></div><a class="text-link" href="{{ route('admin.packages.master.index') }}">Kembali</a></div>
<form class="panel form-section banquet-form" method="POST" action="{{ $package->exists ? route('admin.packages.master.update', $package) : route('admin.packages.master.store') }}">
    @csrf @if($package->exists) @method('PUT') @endif
    @if(!$package->exists)<div class="form-field"><label for="slug">Kode paket</label><input id="slug" name="slug" value="{{ old('slug') }}" required maxlength="50"><small>Kode stabil, huruf dan angka tanpa spasi.</small>@error('slug')<small class="field-error">{{ $message }}</small>@enderror</div>@else<p>Kode paket: <strong>{{ $package->slug }}</strong></p>@endif
    <div class="banquet-form-grid">
        <div class="form-field"><label for="name">Nama paket</label><input id="name" name="name" value="{{ old('name', $package->name) }}" required maxlength="150">@error('name')<small class="field-error">{{ $message }}</small>@enderror</div>
        <div class="form-field"><label for="category">Kategori</label><input id="category" name="category" value="{{ old('category', $package->category) }}" required maxlength="80">@error('category')<small class="field-error">{{ $message }}</small>@enderror</div>
        <div class="form-field"><label for="price_per_pax">Tarif indikatif per pax (Rp)</label><input id="price_per_pax" type="number" name="price_per_pax" min="1" value="{{ old('price_per_pax', $package->price_per_pax) }}" required>@error('price_per_pax')<small class="field-error">{{ $message }}</small>@enderror</div>
        <div class="form-field"><label for="min_pax">Minimal peserta (pax)</label><input id="min_pax" type="number" name="min_pax" min="1" max="1000" value="{{ old('min_pax', $package->min_pax) }}" required>@error('min_pax')<small class="field-error">{{ $message }}</small>@enderror</div>
    </div>
    <div class="form-field"><label for="description">Deskripsi</label><textarea id="description" name="description" rows="3" required>{{ old('description', $package->description) }}</textarea>@error('description')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-field"><label for="venues_text">Venue yang dapat dipilih (satu per baris)</label><textarea id="venues_text" name="venues_text" rows="3" required>{{ old('venues_text', implode("\n", $package->venues ?? [])) }}</textarea>@error('venues_text')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-field"><label for="highlights_text">Fasilitas termasuk (satu per baris)</label><textarea id="highlights_text" name="highlights_text" rows="4">{{ old('highlights_text', implode("\n", $package->highlights ?? [])) }}</textarea>@error('highlights_text')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-field"><label for="image">Ilustrasi</label><select id="image" name="image"><option value="">Ilustrasi standar</option>@foreach(['intimate-wedding.jpg' => 'Wedding', 'bistro-cafe.jpg' => 'Bistro', 'diamond-room.jpg' => 'Meeting', 'dining.jpg' => 'Perjamuan'] as $file => $label)<option value="images/events/{{ $file }}" @selected(old('image', $package->image) === 'images/events/'.$file)>{{ $label }}</option>@endforeach</select>@error('image')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-actions"><button class="button" type="submit">Simpan Paket</button><a class="button outline" href="{{ route('admin.packages.master.index') }}">Batal</a></div>
</form>
@endsection
