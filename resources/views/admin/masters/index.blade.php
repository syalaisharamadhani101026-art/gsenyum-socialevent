@extends('layouts.admin')
@section('title', 'Master Acara')
@section('breadcrumb', 'Master Data')
@section('content')
<div class="management-heading"><div><p class="eyebrow">Informasi acara yang dapat digunakan ulang</p><h2>Master Acara</h2><p>Kelola profil acara dan estimasi biaya standar untuk jadwal baru.</p></div><a class="button" href="{{ route('admin.masters.create') }}">+ Tambah Master Acara</a></div>
<section class="panel management-table">
    @if($masters->isEmpty())<div class="empty-state"><span class="icon-tile"><x-icon name="calendar"/></span><h2>Belum ada master acara</h2><p>Mulai dengan profil acara, lalu gunakan kembali saat membuat jadwal.</p><a class="button" href="{{ route('admin.masters.create') }}">Buat Master Pertama</a></div>
    @else
    <div class="table-scroll"><table class="event-table master-data-table"><thead><tr><th>Judul Acara</th><th>Kategori</th><th>Estimasi Standar</th><th>Jumlah Jadwal</th><th>Aksi</th></tr></thead><tbody>
        @foreach($masters as $master)<tr><td>{{ $master->title }}</td><td>{{ $master->categoryName() ?: 'Belum dipetakan — pilih kategori melalui Edit' }}</td><td class="nowrap">Rp {{ number_format($master->costs_sum_amount ?? 0, 0, ',', '.') }}</td><td>{{ $master->schedules_count }}</td><td><x-admin-record-actions :edit-url="route('admin.masters.edit', $master)" :delete-url="route('admin.masters.destroy', $master)" :label="$master->title" :blocked-reason="$master->schedules_count ? 'Master acara tidak bisa dihapus karena digunakan oleh '.$master->schedules_count.' jadwal.' : null"/></td></tr>@endforeach
    </tbody></table></div>
    @endif
</section>
<x-pagination :paginator="$masters"/>
<div class="dashboard-note"><x-icon name="info"/><p>Estimasi standar menjadi acuan jadwal baru. Jadwal yang sudah disimpan memiliki salinan informasi dan estimasi sendiri.</p></div>
<x-master-data-dialogs :error-message="$errors->first()"/>
@endsection
