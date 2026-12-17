@extends('layouts.admin')
@section('title', 'Pembayaran Ticket')
@section('breadcrumb', 'Transaksi')
@section('hide-admin-title', '1')
@section('content')
<div class="management-heading schedule-heading"><div><p class="eyebrow">Midtrans Sandbox</p><h1>Pembayaran Ticket</h1><p>Verifikasi ulang melalui backend. Pembatalan hanya untuk pembayaran belum lunas yang melewati batas bayar atau waktu selesai acara; kursi dilepas setelah penutupan dikonfirmasi.</p></div></div>
<form class="panel reservation-filters expense-filters" method="GET" action="{{ route('admin.payments.index') }}">
    <div class="form-field"><label for="payment-schedule">Jadwal Acara</label><select id="payment-schedule" name="schedule_id"><option value="">Semua Jadwal</option>@foreach($schedules as $schedule)<option value="{{ $schedule->id }}" @selected((int) ($filters['schedule_id'] ?? 0) === $schedule->id)>{{ $schedule->title }} · {{ $schedule->date->format('d/m/Y') }}</option>@endforeach</select></div>
    <x-form-field name="from" label="Tanggal Transaksi Mulai" type="date" :value="$filters['from'] ?? ''" :use-old="false"/>
    <x-form-field name="to" label="Tanggal Transaksi Sampai" type="date" :value="$filters['to'] ?? ''" :use-old="false"/>
    <div class="form-field"><label for="payment-status">Status Pembayaran</label><select name="status" id="payment-status"><option value="">Semua Status</option>@foreach(\App\Models\PaymentAttempt::LIST_STATUSES as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
    <button class="button" type="submit">Terapkan</button><a class="text-link" href="{{ route('admin.payments.index') }}">Reset</a>
</form>
<p class="form-help">Periode memakai tanggal percobaan pembayaran dibuat dalam WIB, termasuk yang belum lunas.</p>
<section class="panel management-table">
@if($attempts->isEmpty())<div class="empty-state"><h2>Belum ada pembayaran yang sesuai</h2><p>Coba jadwal, periode, atau status lain.</p></div>
@else<div class="table-scroll" role="region" tabindex="0" aria-label="Daftar pembayaran ticket"><table class="event-table schedule-management-table payment-table">
<thead><tr><th>Kode Reservasi</th><th>Order ID Midtrans</th><th>Nominal</th><th>Referensi Provider</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody>@foreach($attempts as $attempt)
    @php($listStatus = $attempt->listingStatus())
    <tr><td><a class="text-link" href="{{ route('admin.reservations.show', $attempt->reservation) }}">{{ $attempt->reservation->code }}</a></td>
        <td class="payment-order">{{ $attempt->order_id }}</td><td class="nowrap">Rp {{ number_format($attempt->amount, 0, ',', '.') }}</td>
        <td>{{ $attempt->provider_transaction_id ?: 'Belum tersedia' }}<small>{{ $attempt->provider_status }} · {{ $attempt->payment_type }}</small><small>{{ $attempt->verified_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</small></td>
        <td><span class="badge {{ $listStatus === 'success' ? 'open' : ($listStatus === 'failed' ? 'full' : 'warning') }}">{{ \App\Models\PaymentAttempt::LIST_STATUSES[$listStatus] }}</span></td>
        <td><div class="table-actions">
            <form method="POST" action="{{ route('admin.payments.check', $attempt) }}">@csrf<button class="icon-button record-action" type="submit" title="Verifikasi Ulang" aria-label="Verifikasi Ulang {{ $attempt->order_id }}"><x-icon name="refresh" size="16"/></button></form>
            @if($attempt->canAdminCancel())<form method="POST" action="{{ route('admin.payments.cancel', $attempt) }}" data-confirm-title="Batalkan pembayaran?" data-confirm-message="Status terbaru akan diperiksa ke Midtrans. Pembayaran berhasil tetap dipertahankan. Kursi hanya dilepas jika penutupan dikonfirmasi dan tidak ada percobaan terkait yang masih aktif.">@csrf<input type="hidden" name="confirm" value="1"><button class="icon-button record-action danger" type="submit" title="Batalkan Pembayaran" aria-label="Batalkan Pembayaran {{ $attempt->order_id }}"><x-icon name="circle-x" size="16"/></button><noscript><label><input type="checkbox" required> Saya menyetujui pemeriksaan dan pembatalan pembayaran.</label></noscript></form>@endif
        </div></td>
    </tr>
@endforeach</tbody></table></div>@endif
</section><x-pagination :paginator="$attempts"/>
<x-confirmation-dialog/>
@endsection
