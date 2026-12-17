@extends('layouts.admin')
@section('title', $schedule->title)
@section('breadcrumb', 'Transaksi / Penjualan Ticket Acara')
@section('breadcrumb-current', 'Detail Pelaksanaan')
@section('hide-admin-title', '1')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush
@section('content')
<div class="schedule-detail">
<div class="management-heading schedule-heading"><div><h1>{{ $schedule->title }}</h1><p>Informasi pelaksanaan dan reservasi acara. Semua waktu dalam WIB.</p></div><a class="text-link" href="{{ route('admin.schedules.index') }}">Kembali ke daftar</a></div>
<section class="panel form-section"><h2>Detail Pelaksanaan</h2><dl class="reservation-facts">
<div><dt>Status pendaftaran</dt><dd><x-schedule-status :status="$schedule->status"/></dd></div>
<div><dt>Tanggal / jam</dt><dd>{{ $schedule->date->format('d/m/Y') }} · {{ substr($schedule->start_time, 0, 5) }} - {{ substr($schedule->end_time, 0, 5) }} WIB</dd></div>
<div><dt>Lokasi</dt><dd>{{ $schedule->location }}</dd></div>
<div><dt>Harga per tiket</dt><dd>Rp {{ number_format($schedule->price, 0, ',', '.') }}</dd></div>
<div><dt>Kuota</dt><dd>{{ $schedule->capacity }} tiket</dd></div>
<div><dt>Pelaksanaan acara</dt><dd><span class="badge {{ $schedule->completed_at ? 'open' : 'warning' }}">{{ $schedule->completed_at ? 'Terlaksana' : ($schedule->readyToComplete() ? 'Siap Dikonfirmasi' : 'Belum Siap Dikonfirmasi') }}</span></dd></div>
@if($schedule->completed_at)<div><dt>Tanggal benar-benar terlaksana</dt><dd>{{ $schedule->occurred_on->format('d/m/Y') }}</dd></div><div><dt>Konfirmasi admin</dt><dd>{{ $schedule->completedBy?->name }} · {{ $schedule->completed_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd></div>@endif
</dl>
@if(! $schedule->completed_at)<a class="text-link" href="{{ route('admin.schedules.edit', $schedule) }}">Edit Jadwal</a>@else<p class="form-help">Jadwal yang sudah dikonfirmasi bersifat baca saja.</p>@endif
</section>
@if($schedule->readyToComplete())
<form class="panel form-section" method="POST" action="{{ route('admin.schedules.complete', $schedule) }}" data-confirm-title="Konfirmasi acara terlaksana?" data-confirm-message="Pendaftaran ditutup dan tanggal pelaksanaan disimpan.">@csrf
    <h2>Konfirmasi Acara Terlaksana</h2><x-form-field type="date" name="occurred_on" label="Tanggal acara benar-benar terlaksana (WIB)" :value="$schedule->date->format('Y-m-d')" :max="now('Asia/Jakarta')->format('Y-m-d')" required/>
    <label class="confirmation-checkbox"><input type="checkbox" name="confirm" value="1" required> Saya memastikan acara benar-benar telah terlaksana. Konfirmasi ini juga menutup pendaftaran.</label><button class="button" type="submit">Konfirmasi Acara Terlaksana</button>
</form>
@endif
<section id="evaluasi-acara" class="panel form-section event-evaluation" aria-labelledby="evaluation-heading">
    <div class="event-evaluation-heading"><div><p class="eyebrow">Alat bantu keputusan · {{ \App\Support\EventEvaluation::RULE_VERSION }}</p><h2 id="evaluation-heading">Evaluasi Acara</h2><p>Satu pelaksanaan; keputusan akhir tetap dibuat manusia. Target 70% okupansi dan 80% kehadiran adalah parameter prototipe yang disetujui, bukan kebijakan resmi hotel.</p></div><span class="dss-state">{{ $evaluation['result'] }}</span></div>
    <dl class="reservation-facts event-evaluation-facts">
        <div><dt>Tahap acara</dt><dd>{{ $schedule->completed_at ? 'Terlaksana' : ($schedule->hasStarted() ? 'Belum dikonfirmasi' : 'Mendatang') }}</dd></div>
        <div><dt>Peninjauan data</dt><dd>{{ $evaluation['review_status'] }}</dd></div>
        <div><dt>Laba operasional tercatat</dt><dd>Rp {{ number_format($evaluation['profit'], 0, ',', '.') }} <small>{{ $evaluation['review_status'] === 'Sudah ditinjau' ? 'Data ditinjau' : 'Belum final' }}</small></dd></div>
        <div><dt>Okupansi operasional</dt><dd>{{ $evaluation['occupancy'] === null ? 'Tidak dapat dihitung' : number_format($evaluation['occupancy'], 1, ',', '.').'%' }} · {{ $evaluation['sold'] }} tiket sah Production / {{ $schedule->capacity }} kuota</dd></div>
        <div><dt>Kehadiran operasional saat ini</dt><dd>{{ $evaluation['attendance'] === null ? 'Tidak dapat dihitung' : number_format($evaluation['attendance'], 1, ',', '.').'%' }} · {{ $evaluation['checked_in'] }} check-in / {{ $evaluation['sold'] }} tiket sah Production</dd></div>
        <div><dt>Pendapatan / beban jurnal</dt><dd><a href="{{ route('admin.reports.revenue', ['schedule_id' => $schedule->id, 'from' => '1900-01-01', 'to' => '9999-12-31']) }}">Rp {{ number_format($evaluation['finance']['revenue'], 0, ',', '.') }} pendapatan</a> · <a href="{{ route('admin.reports.profit-loss', ['schedule_id' => $schedule->id, 'from' => '1900-01-01', 'to' => '9999-12-31']) }}">Rp {{ number_format($evaluation['finance']['expenses'], 0, ',', '.') }} beban</a></dd></div>
    </dl>
    <div class="event-evaluation-explanation">
        <h3>Dasar dan alasan</h3>
        <p>Laba = pendapatan pengakuan sah dikurangi beban langsung dan operasional Diposting dengan jurnal sah sepanjang riwayat jadwal. Okupansi = tiket sah Production / kuota jadwal; kehadiran = tiket sah Production yang sedang check-in / tiket sah Production. Pembayaran Sandbox tidak masuk evaluasi operasional; statistik demo pada dashboard dapat menyertakannya secara terpisah.</p>
        <p>Laba harus lebih besar dari Rp 0 dan okupansi minimal {{ \App\Support\EventEvaluation::OCCUPANCY_TARGET }}%. Kehadiran minimal {{ \App\Support\EventEvaluation::ATTENDANCE_TARGET }}% hanya catatan pendukung, bukan veto. Rasio tanpa penyebut tidak dihitung. Peninjauan admin tidak membuktikan biaya di luar aplikasi sudah tercatat.</p>
        <ul>@foreach($evaluation['reasons'] as $reason)<li>{{ $reason }}</li>@endforeach</ul>
    </div>
    @if(! $reviewAvailable)
        <p class="notice">Riwayat peninjauan belum tersedia sebelum migrasi B5 lanjutan diterapkan. Evaluasi akhir tidak dapat diterbitkan.</p>
    @elseif($evaluation['finished'])
        @if($evaluation['review']?->action === 'confirmed')
            <form method="POST" action="{{ route('admin.schedules.finance-review.reopen', $schedule) }}" class="event-evaluation-form">
                @csrf
                <h3>Buka Kembali Peninjauan</h3>
                <p>Berikan alasan agar data dapat diperbaiki dan ditinjau ulang. Riwayat konfirmasi sebelumnya tetap tersimpan.</p>
                <label for="review-reason">Alasan pembukaan kembali</label><textarea id="review-reason" name="reason" rows="3" maxlength="2000" required>{{ old('reason') }}</textarea>
                @error('reason')<p class="field-error">{{ $message }}</p>@enderror
                <button class="button small outline" type="submit">Buka Kembali Peninjauan</button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.schedules.finance-review.confirm', $schedule) }}" class="event-evaluation-form">
                @csrf
                <h3>Konfirmasi Kelengkapan Data Keuangan</h3>
                <p>Periksa pendapatan operasional yang semestinya diakui, realisasi biaya, status jurnal, dan data yang belum terselesaikan. Konfirmasi ini tidak membuat jurnal.</p>
                <label for="review-note">Catatan peninjauan</label><textarea id="review-note" name="note" rows="3" maxlength="2000" required>{{ old('note') }}</textarea>
                @error('note')<p class="field-error">{{ $message }}</p>@enderror
                @if($evaluation['issues']['posted'] === 0)
                    <label for="no-expense-reason">Alasan acara tidak menimbulkan biaya tercatat</label><textarea id="no-expense-reason" name="no_expense_reason" rows="3" maxlength="2000" required>{{ old('no_expense_reason') }}</textarea>
                    @error('no_expense_reason')<p class="field-error">{{ $message }}</p>@enderror
                @endif
                <label class="confirmation-checkbox"><input type="checkbox" name="confirm" value="1" required> Saya telah meninjau sumber pencatatan yang tersedia dan mencatat keterbatasannya.</label>
                @error('confirm')<p class="field-error">{{ $message }}</p>@enderror
                @error('review')<p class="field-error">{{ $message }}</p>@enderror
                <button class="button small" type="submit">Konfirmasi Peninjauan</button>
            </form>
        @endif
    @endif
    @if($financeReviews->isNotEmpty())
        <div class="event-evaluation-history"><h3>Riwayat Peninjauan</h3><ol>@foreach($financeReviews as $review)<li><strong>{{ $review->action === 'confirmed' ? 'Dikonfirmasi' : 'Dibuka kembali' }}</strong> · {{ $review->reviewer?->name ?? 'Petugas tidak tersedia' }} · {{ $review->created_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · {{ $review->rule_version }}<br>{{ $review->note }}@if($review->no_expense_reason)<br>Tanpa biaya: {{ $review->no_expense_reason }}@endif</li>@endforeach</ol></div>
    @endif
</section>
<section id="reservasi-acara" class="panel management-table">
    <div class="panel-heading"><div><h2>Reservasi Acara</h2><p>Satu baris per pesanan. Status pembayaran mengikuti percobaan terbaru.</p></div></div>
    <form class="reservation-filters schedule-reservation-search" method="GET" action="{{ route('admin.schedules.show', $schedule) }}#reservasi-acara">
        <div class="form-field"><label for="schedule-reservation-search">Kode reservasi atau nama pembeli</label><input id="schedule-reservation-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Cari reservasi acara ini..."></div>
        <div class="form-field"><label for="reservation-status-filter">Status reservasi</label><select id="reservation-status-filter" name="status"><option value="">Semua Status</option>@foreach(['pending' => 'Menunggu Pembayaran', 'expired' => 'Kedaluwarsa', 'confirmed' => 'Terkonfirmasi', 'review' => 'Perlu Tinjauan Admin'] as $value => $label)<option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>@endforeach</select></div>
        <button class="button small" type="submit"><x-icon name="search" size="16"/> Cari</button><a class="text-link" href="{{ route('admin.schedules.show', $schedule) }}#reservasi-acara">Reset</a>
    </form>
    @if($reservations->isEmpty())
        <div class="empty-state"><span class="icon-tile"><x-icon name="ticket"/></span><h3>{{ $search !== '' || $status !== '' ? 'Tidak ada reservasi yang cocok' : 'Belum ada reservasi pada acara ini' }}</h3><p>{{ $search !== '' || $status !== '' ? 'Coba kode reservasi, nama pembeli, atau status lain.' : 'Pesanan yang belum lunas maupun sudah dibayar akan ditampilkan di sini.' }}</p></div>
    @else
        <div class="table-scroll" tabindex="0" role="region" aria-label="Reservasi acara"><table class="event-table schedule-management-table schedule-reservations-table">
            <thead><tr><th>Kode Reservasi</th><th>Nama Pembeli</th><th>Jumlah Tiket</th><th>Total</th><th>Status Pembayaran</th><th>Aksi</th></tr></thead>
            <tbody>@foreach($reservations as $reservation)
                @php($payment = $reservation->latestPayment)
                <tr><td>{{ $reservation->code }}</td><td>{{ $reservation->buyer_name }}</td><td>{{ $reservation->quantity }} tiket</td><td>Rp {{ number_format($reservation->total, 0, ',', '.') }}</td>
                    <td><span class="badge {{ $payment?->status === 'success' ? 'open' : (in_array($payment?->status ?? $reservation->effectiveStatus(), ['expired', 'failed'], true) ? 'full' : 'warning') }}">{{ $payment?->statusLabel() ?? $reservation->statusLabel() }}</span>@if($payment?->environment === 'sandbox')<small>Sandbox</small>@endif</td>
                    <td><div class="table-actions"><a class="icon-button record-action" href="{{ route('admin.reservations.show', ['reservation' => $reservation->id, ...$reservationFilters]) }}" aria-label="Detail reservasi {{ $reservation->code }}" title="Detail Reservasi"><x-icon name="eye" size="16"/></a></div></td>
                </tr>
            @endforeach</tbody>
        </table></div>
    @endif
</section>
<x-pagination :paginator="$reservations"/>
</div>
<x-confirmation-dialog/>
@endsection
