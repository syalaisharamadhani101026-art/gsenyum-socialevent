@extends('layouts.admin')
@section('title', $category->exists ? 'Edit Kategori Acara' : 'Tambah Kategori Acara')
@section('breadcrumb', 'Master Data / Kategori Acara')
@section('content')
<div class="management-heading"><div><h2>{{ $category->exists ? 'Edit Kategori Acara' : 'Tambah Kategori Acara' }}</h2><p>Kategori ini tersedia pada pilihan Master Acara.</p></div><a class="text-link" href="{{ route('admin.categories.index') }}">Kembali ke daftar</a></div>
<form class="management-form" method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
    @csrf @if($category->exists) @method('PUT') @endif
    <section class="panel form-section"><x-form-field name="name" label="Nama kategori" :value="$category->name" maxlength="100" required placeholder="Contoh: Kuliner & Budaya"/><p class="form-help">Nama dengan perbedaan huruf besar-kecil atau spasi dianggap kategori yang sama. Jadwal lama tetap menyimpan nama kategorinya sendiri.</p></section>
    <div class="form-actions"><a class="button outline" href="{{ route('admin.categories.index') }}">Batal</a><button class="button" type="submit">Simpan Kategori</button></div>
</form>
@endsection
