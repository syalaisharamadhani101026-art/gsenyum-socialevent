@extends('layouts.admin')
@section('title', 'Kategori Acara')
@section('breadcrumb', 'Master Data')
@section('content')
<div class="management-heading"><div><p class="eyebrow">Kategori publik acara</p><h2>Kategori Acara</h2><p>Kelompokkan profil acara. Kategori ini terpisah dari kelompok akun dan beban.</p></div><a class="button" href="{{ route('admin.categories.create') }}">+ Tambah Kategori</a></div>
<section class="panel management-table">
    @if($categories->isEmpty())<div class="empty-state"><h2>Belum ada kategori acara</h2><p>Tambahkan kategori agar dapat dipilih pada formulir Master Acara.</p></div>
    @else<div class="table-scroll"><table class="event-table master-data-table category-table"><thead><tr><th>Nama Kategori</th><th>Jumlah Master Acara</th><th>Aksi</th></tr></thead><tbody>
    @foreach($categories as $category)<tr><td>{{ $category->name }}</td><td>{{ $category->masters_count }}</td><td><x-admin-record-actions :edit-url="route('admin.categories.edit', $category)" :delete-url="route('admin.categories.destroy', $category)" :label="$category->name" :blocked-reason="$category->masters_count ? 'Kategori acara tidak bisa dihapus karena digunakan oleh '.$category->masters_count.' master acara.' : null"/></td></tr>@endforeach
    </tbody></table></div>@endif
</section>
<x-pagination :paginator="$categories"/>
<x-master-data-dialogs :error-message="$errors->first()"/>
@endsection
