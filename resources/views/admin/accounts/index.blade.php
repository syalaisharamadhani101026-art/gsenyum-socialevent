@extends('layouts.admin')
@section('title', 'Daftar Akun (COA)')
@section('breadcrumb', 'Master Data')
@section('content')
<div class="management-heading"><div><p class="eyebrow">Daftar akun</p><h2>Daftar Akun (COA)</h2><p>Akun aset, uang muka, pendapatan, dan beban Social Event.</p><a class="text-link" href="{{ route('admin.revenue-mapping.edit') }}">Pemetaan Jurnal Uang Muka & Pendapatan</a></div><a class="button" href="{{ route('admin.accounts.create') }}">+ Tambah Akun</a></div>
<section class="panel management-table">
    @if($accounts->isEmpty())<div class="empty-state"><h2>Belum ada akun</h2><p>Tambahkan akun Kas/Bank dan akun beban untuk mencatat realisasi.</p></div>
    @else<div class="table-scroll"><table class="event-table master-data-table"><thead><tr><th>Kode</th><th>Nama Akun</th><th>Kelompok</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @foreach($accounts as $account)<tr><td>{{ $account->code }}</td><td>{{ $account->name }}</td><td>{{ $account->groupLabel() }}</td>
        <td><span @class(['account-status', 'active' => $account->is_active]) role="img" aria-label="{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}" title="{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}"><x-icon :name="$account->is_active ? 'check' : 'close'"/></span></td>
        <td><x-admin-record-actions :edit-url="route('admin.accounts.edit', $account)" :delete-url="route('admin.accounts.destroy', $account)" :label="$account->code.' '.$account->name" :blocked-reason="$account->deletionReason() ? 'Akun tidak bisa dihapus. '.$account->deletionReason() : null"/></td>
    </tr>@endforeach
    </tbody></table></div>@endif
</section><x-pagination :paginator="$accounts"/>
<div class="dashboard-note"><x-icon name="info"/><p>Akun yang sudah dipakai tetap disimpan. Nonaktifkan akun untuk menghentikan pemakaian baru tanpa menghapus riwayat jurnal.</p></div>
<x-master-data-dialogs :error-message="$errors->first()"/>
@endsection
