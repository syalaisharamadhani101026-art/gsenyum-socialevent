@extends('layouts.admin')
@section('title', 'Penjualan Ticket Acara')
@section('breadcrumb', 'Transaksi')
@section('hide-admin-title', '1')
@section('content')
<div class="management-heading schedule-heading"><div><p class="eyebrow">Pelaksanaan social event</p><h1>Penjualan Ticket Acara</h1><p>Kelola jadwal, kuota, dan publikasi katalog customer. Semua waktu dalam WIB.</p></div><a class="button" href="{{ route('admin.schedules.create') }}">+ Tambah Jadwal</a></div>
<section class="panel management-table">
    @if($schedules->isEmpty())<div class="empty-state"><span class="icon-tile"><x-icon name="calendar"/></span><h2>Belum ada jadwal acara</h2><p>Pilih master acara untuk membuat jadwal pertama sebagai Draf.</p><a class="button" href="{{ route('admin.schedules.create') }}">Buat Jadwal Pertama</a></div>
    @else
    <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar penjualan ticket acara"><table class="event-table schedule-table schedule-management-table"><thead><tr><th>Nama Acara</th><th>Jadwal / Lokasi</th><th>Harga / Kuota</th><th>Total Estimasi</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @foreach($schedules as $schedule)<tr>
            <td>{{ $schedule->title }}<small>{{ $schedule->category }}</small></td>
            <td>{{ $schedule->date->locale('id')->translatedFormat('j F Y') }}<small>{{ substr($schedule->start_time, 0, 5) }} – {{ substr($schedule->end_time, 0, 5) }} WIB</small><small>{{ $schedule->location }}</small></td>
            <td class="nowrap">Rp {{ number_format($schedule->price, 0, ',', '.') }}<small>{{ $schedule->capacity }} tiket</small></td>
            <td class="nowrap">Rp {{ number_format($schedule->costs_sum_amount ?? 0, 0, ',', '.') }}</td>
            <td><x-schedule-status :status="$schedule->status"/></td>
            <td><div class="table-actions"><a class="icon-button record-action" href="{{ route('admin.schedules.show', $schedule) }}" aria-label="Detail / Pelaksanaan {{ $schedule->title }}" title="Detail / Pelaksanaan"><x-icon name="document" size="16"/></a>@if(! $schedule->completed_at)<a class="icon-button record-action" href="{{ route('admin.schedules.edit', $schedule) }}" aria-label="Edit {{ $schedule->title }}" title="Edit"><x-icon name="pencil" size="16"/></a>@endif
                @if($schedule->status !== \App\Models\EventSchedule::DRAFT)<a class="icon-button record-action" href="{{ route('events.show', $schedule->slug) }}" aria-label="Lihat Publik {{ $schedule->title }}" title="Lihat Publik"><x-icon name="eye" size="16"/></a>@endif
                @if($schedule->status === \App\Models\EventSchedule::DRAFT)
                    <form method="POST" action="{{ route('admin.schedules.publish', $schedule) }}" data-confirm-title="Publikasikan jadwal?" data-confirm-message="Jadwal dipublikasikan. Penawaran pada beranda dan katalog mengikuti waktu, status pendaftaran, serta sisa tiket.">@csrf<input type="hidden" name="confirm" value="1"><button class="icon-button record-action" type="submit" aria-label="Publikasikan {{ $schedule->title }}" title="Publikasikan"><x-icon name="check" size="16"/></button><noscript><label><input type="checkbox" required> Saya setuju mempublikasikan jadwal ini.</label></noscript></form>
                @elseif($schedule->status === \App\Models\EventSchedule::PUBLISHED)
                    <form method="POST" action="{{ route('admin.schedules.close', $schedule) }}" data-confirm-title="Tutup pendaftaran?" data-confirm-message="Informasi acara tetap terlihat publik dengan label Pendaftaran Ditutup.">@csrf<input type="hidden" name="confirm" value="1"><button class="icon-button record-action" type="submit" aria-label="Tutup Pendaftaran {{ $schedule->title }}" title="Tutup Pendaftaran"><x-icon name="lock" size="16"/></button><noscript><label><input type="checkbox" required> Saya setuju menutup pendaftaran.</label></noscript></form>
                @endif
            </div></td>
        </tr>@endforeach
    </tbody></table></div>
    @endif
</section>
<x-pagination :paginator="$schedules"/>
<div class="dashboard-note"><x-icon name="info"/><p>Estimasi biaya belum menjadi realisasi, jurnal, atau angka laporan. Kursi tersedia pada katalog mengikuti reservasi aktif yang belum kedaluwarsa.</p></div>
<x-confirmation-dialog/>
@endsection
