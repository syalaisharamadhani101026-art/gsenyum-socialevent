@extends('layouts.admin')
@section('title', 'Reservasi & Tiket')
@section('breadcrumb', 'Transaksi')
@section('content')
<div class="management-heading"><div><p class="eyebrow">Pemantauan reservasi tamu</p><h2>Reservasi & Tiket</h2><p>Daftar pesanan dan pemegang tiket. Data pada halaman ini bersifat baca saja.</p></div></div>
<form class="panel reservation-filters" method="GET" action="{{ route('admin.reservations.index') }}">
    <div class="form-field"><label for="schedule-filter">Jadwal acara</label><select id="schedule-filter" name="schedule_id"><option value="">Semua Jadwal</option>@foreach($schedules as $schedule)<option value="{{ $schedule->id }}" @selected((int) ($filters['schedule_id'] ?? 0) === $schedule->id)>{{ $schedule->title }} · {{ $schedule->date->format('d/m/Y') }}</option>@endforeach</select></div>
    <div class="form-field"><label for="status-filter">Status</label><select id="status-filter" name="status"><option value="">Semua Status</option>@foreach(['pending'=>'Menunggu Pembayaran', 'expired'=>'Kedaluwarsa', 'confirmed'=>'Terkonfirmasi', 'review'=>'Perlu Tinjauan Admin'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div><button class="button" type="submit">Terapkan Filter</button><a class="text-link" href="{{ route('admin.reservations.index') }}">Reset</a>
</form>
<section class="panel management-table">@if($reservations->isEmpty())<div class="empty-state"><span class="icon-tile"><x-icon name="ticket"/></span><h2>Belum ada reservasi yang sesuai</h2><p>Pesanan customer akan tampil di sini setelah dikonfirmasi.</p></div>@else
    <div class="table-scroll"><table class="event-table"><thead><tr><th>Kode / Pembeli</th><th>Jadwal</th><th>Jumlah</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @foreach($reservations as $reservation)<tr><td><strong>{{ $reservation->code }}</strong><small>{{ $reservation->buyer_name }}</small></td><td>{{ $reservation->schedule->title }}<small>{{ $reservation->schedule->date->locale('id')->translatedFormat('j F Y') }}</small></td><td>{{ $reservation->quantity }} tiket</td><td class="nowrap">Rp {{ number_format($reservation->total, 0, ',', '.') }}</td><td><x-reservation-status :reservation="$reservation"/></td><td><a class="text-link" href="{{ route('admin.reservations.show', $reservation) }}">Lihat Detail</a></td></tr>@endforeach
    </tbody></table></div>@endif</section><x-pagination :paginator="$reservations"/>
<div class="dashboard-note"><x-icon name="info"/><p>Pembayaran diverifikasi melalui Midtrans Sandbox. Transaksi yang belum pasti tetap menahan kursi sampai hasil rekonsiliasi jelas.</p></div>
@endsection
