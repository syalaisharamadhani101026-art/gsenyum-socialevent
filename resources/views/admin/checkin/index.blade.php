@extends('layouts.admin')
@section('title', 'Validasi & Check-in Tiket')
@section('breadcrumb', 'Transaksi')
@section('hide-admin-title', 'true')
@push('styles')
<style>
.checkin-layout{display:grid;gap:22px}.checkin-heading h1{font-size:32px;margin:5px 0}.checkin-heading p{color:var(--muted);font-size:13px}
.checkin-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.checkin-stats .panel{padding:20px}.checkin-stats strong{display:block;font-size:25px;color:var(--dark-gold);margin-top:6px}
.checkin-filter{display:flex;align-items:end;gap:12px;flex-wrap:wrap;padding:18px}.checkin-filter label{flex:1;min-width:220px;font-size:13px}.checkin-filter select{display:block;width:100%;margin-top:6px}
.checkin-search{padding:24px}.checkin-search form{display:flex;gap:12px;margin-top:14px}.checkin-search input{flex:1;min-width:0;text-transform:uppercase}
.checkin-result{padding:24px}.checkin-result-head{display:flex;justify-content:space-between;align-items:start;gap:16px;flex-wrap:wrap}.checkin-result-head h2{font-size:25px;margin:4px 0}
.checkin-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin:20px 0}.checkin-meta div{padding:13px;background:var(--cream);border-radius:9px;font-size:13px}.checkin-meta small{display:block;color:var(--muted);margin-bottom:4px}
.checkin-action-form{display:flex;gap:12px;flex-wrap:wrap;align-items:end}.checkin-action-form label{flex:1;min-width:220px;font-size:12px}.checkin-action-form input{display:block;width:100%;margin-top:5px}
.checkin-history{margin-top:22px;border-top:1px solid var(--line);padding-top:18px}.checkin-history h3{font-size:19px;margin-bottom:12px}.checkin-history ol{list-style:none;padding:0;margin:0}.checkin-history li{border-bottom:1px solid var(--line);padding:12px 0;font-size:13px}.checkin-history li:last-child{border:0}.checkin-history small{display:block;color:var(--muted);margin-top:4px;font-size:12px}
.checkin-table th,.checkin-table td{text-align:center;vertical-align:middle;padding:10px 12px;font-size:12px}.checkin-table th{white-space:nowrap}.checkin-table td{border-bottom:1px solid var(--line)}
.checkin-layout .record-action{width:44px;height:44px;border:0;background:transparent}.checkin-layout .record-action:focus-visible{outline:2px solid var(--gold);outline-offset:1px}
.checkin-undo-dialog label{display:block;margin-top:16px;font-size:13px}.checkin-undo-dialog textarea{display:block;width:100%;margin-top:7px;min-height:90px}
@media(max-width:800px){.checkin-stats{grid-template-columns:1fr}.checkin-meta{grid-template-columns:1fr}.checkin-search form{flex-direction:column}.checkin-search button{width:100%}}
</style>
@endpush
@section('content')
<div class="checkin-layout">
    <div class="checkin-heading">
        <p class="eyebrow">Front Office & Banquet</p>
        <h1>Validasi & Check-in Tiket Acara</h1>
        <p>Periksa kode tiket, pembayaran, dan jadwal sebelum mencatat kehadiran.</p>
    </div>
    <form class="panel checkin-filter" method="GET" action="{{ route('admin.checkin.index') }}">
        <label for="schedule_id">Jadwal Acara
            <select id="schedule_id" name="schedule_id">
                <option value="">Semua Jadwal</option>
                @foreach($schedules as $schedule)
                    <option value="{{ $schedule->id }}" @selected($selectedScheduleId == $schedule->id)>{{ $schedule->title }} · {{ $schedule->date->format('d/m/Y') }}</option>
                @endforeach
            </select>
        </label>
        <button class="button" type="submit">Terapkan</button>
        <a class="button outline" href="{{ route('admin.checkin.index') }}">Reset</a>
    </form>
    <div class="checkin-stats">
        <article class="panel"><span>Tiket sah terjual</span><strong>{{ number_format($totalPaid, 0, ',', '.') }}</strong></article>
        <article class="panel"><span>Peserta sedang check-in</span><strong>{{ number_format($totalCheckedIn, 0, ',', '.') }}</strong></article>
        <article class="panel"><span>Tingkat kehadiran</span><strong>{{ number_format($attendanceRate, 1, ',', '.') }}%</strong></article>
    </div>
    <section class="panel checkin-search">
        <h2 style="font-size:20px;">Cari Tiket</h2>
        <p class="muted" style="font-size:12px;">Masukkan kode tiket. Kode reservasi membuka tiket pertama; gunakan kode tiket untuk peserta lain.</p>
        <form method="POST" action="{{ route('admin.checkin.lookup') }}">
            @csrf
            <label class="sr-only" for="ticket_code_input">Kode tiket atau reservasi</label>
            <input id="ticket_code_input" name="code" type="text" maxlength="40" placeholder="Kode tiket atau reservasi" value="{{ old('code') }}" autocomplete="off" required>
            <button class="button" type="submit"><x-icon name="search" size="16"/> Periksa Tiket</button>
        </form>
        @foreach(['success', 'warning', 'error', 'info', 'searchError'] as $notice)
            @if(session($notice))<div class="notice" role="status" style="margin-top:16px;">{{ session($notice) }}</div>@endif
        @endforeach
    </section>
    @if($selectedTicket)
        @php($schedule = $selectedTicket->reservation->schedule)
        <section class="panel checkin-result">
            <div class="checkin-result-head">
                <div>
                    <p class="eyebrow">Detail Tiket</p>
                    <h2>{{ $selectedTicket->holder_name }}</h2>
                    <code>{{ $selectedTicket->code ?? 'Kode belum terbit' }}</code>
                </div>
                <span class="badge {{ $selectedTicket->isCheckedIn() ? 'success' : ($eligibilityProblem || $windowProblem ? 'demo' : 'success') }}">
                    {{ $selectedTicket->isCheckedIn() ? 'Sudah check-in' : ($eligibilityProblem ? 'Tiket belum sah' : ($windowProblem ?? 'Siap check-in')) }}
                </span>
            </div>
            <div class="checkin-meta">
                <div><small>Acara dan Jadwal</small><strong>{{ $schedule->title }}</strong><br>{{ $schedule->date->locale('id')->translatedFormat('l, j F Y') }} · {{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }} WIB</div>
                <div><small>Lokasi</small><strong>{{ $schedule->location }}</strong></div>
                <div><small>Jendela Konfirmasi</small>{{ $schedule->startsAt()->subHour()->locale('id')->translatedFormat('d F Y, H:i') }} sampai {{ $schedule->endsAt()->locale('id')->translatedFormat('d F Y, H:i') }} WIB</div>
                <div><small>Reservasi</small>{{ $selectedTicket->reservation->code }} · {{ $selectedTicket->reservation->buyer_name }}</div>
            </div>
            @if($eligibilityProblem)<div class="notice" role="status">{{ $eligibilityProblem }}</div>@endif
            @if($windowProblem && ! $selectedTicket->isCheckedIn())<div class="notice" role="status">{{ $windowProblem }}</div>@endif
            @if($selectedTicket->isCheckedIn())
                <p>Check-in terakhir: <strong>{{ $selectedTicket->checked_in_at->format('d/m/Y H:i') }} WIB</strong> oleh {{ $selectedTicket->checked_in_by ?? 'Petugas tidak tercatat' }}.</p>
                <button class="icon-button record-action danger" type="button" title="Batalkan Check-in" aria-label="Batalkan Check-in tiket {{ $selectedTicket->code }}" onclick="document.getElementById('checkin-undo-dialog').showModal()"><x-icon name="circle-x" size="16"/></button>
            @elseif($canConfirm)
                <form class="checkin-action-form" method="POST" action="{{ route('admin.checkin.confirm') }}">
                    @csrf
                    <input type="hidden" name="ticket_id" value="{{ $selectedTicket->id }}">
                    <label>Catatan opsional <input type="text" name="notes" maxlength="255" value="{{ old('notes') }}" placeholder="Misalnya meja atau kebutuhan layanan"></label>
                    <button class="button" type="submit">Konfirmasi Check-in</button>
                </form>
            @endif
            <div class="checkin-history">
                <h3>Riwayat Tindakan</h3>
                @if($legacyCheckin)<p class="muted">Check-in lama tidak memiliki riwayat petugas dan alasan yang lengkap. Statusnya tetap dipertahankan.</p>@endif
                @if($history->isEmpty())<p class="muted">Belum ada tindakan yang tercatat dalam riwayat baru.</p>
                @else
                    <ol>
                        @foreach($history as $action)
                            <li><strong>{{ $action->action === 'confirmed' ? 'Konfirmasi Check-in' : 'Pembatalan Check-in' }}</strong> · {{ $action->admin_name }} · {{ $action->occurred_at->format('d/m/Y H:i') }} WIB
                                @if($action->note)<small>{{ $action->action === 'cancelled' ? 'Alasan' : 'Catatan' }}: {{ $action->note }}</small>@endif
                                @if($action->action === 'cancelled' && $action->prior_checked_in_at)<small>Status sebelumnya: {{ $action->prior_checked_in_at->format('d/m/Y H:i') }} WIB{{ $action->prior_staff_name ? ' oleh '.$action->prior_staff_name : '' }}.</small>@endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>
        @if($selectedTicket->isCheckedIn())
            <dialog id="checkin-undo-dialog" class="confirmation-dialog checkin-undo-dialog" aria-labelledby="checkin-undo-title">
                <h2 id="checkin-undo-title">Batalkan Check-in?</h2>
                <p>Status kehadiran akan dikoreksi. Tindakan dan alasannya tersimpan dalam riwayat.</p>
                <form method="POST" action="{{ route('admin.checkin.undo', $selectedTicket) }}">
                    @csrf
                    <label for="undo_reason">Alasan pembatalan wajib diisi</label>
                    <textarea id="undo_reason" name="reason" maxlength="255" required></textarea>
                    <div class="form-actions"><button class="button outline" type="button" onclick="this.closest('dialog').close()">Tutup</button><button class="button" type="submit">Batalkan Check-in</button></div>
                </form>
            </dialog>
        @endif
    @endif
    <section class="panel" style="padding:20px;">
        <h2 style="font-size:20px;margin-bottom:14px;">Peserta yang Sedang Check-in</h2>
        @if($recentCheckins->isEmpty())<p class="muted">Belum ada peserta check-in untuk jadwal yang dipilih.</p>
        @else
            <div class="table-scroll"><table class="event-table checkin-table"><thead><tr><th>Waktu WIB</th><th>Kode Tiket</th><th>Pemegang</th><th>Acara</th><th>Petugas</th><th>Aksi</th></tr></thead><tbody>
                @foreach($recentCheckins as $ticket)
                    <tr><td>{{ $ticket->checked_in_at->format('d/m/Y H:i') }}</td><td>{{ $ticket->code }}</td><td>{{ $ticket->holder_name }}</td><td>{{ $ticket->reservation->schedule->title }}</td><td>{{ $ticket->checked_in_by ?? 'Tidak tercatat' }}</td><td><a class="icon-button record-action" href="{{ route('admin.checkin.index', ['ticket' => $ticket->id, 'schedule_id' => $selectedScheduleId]) }}" title="Lihat Detail" aria-label="Lihat Detail tiket {{ $ticket->code }}"><x-icon name="eye" size="16"/></a></td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
</div>
@endsection
