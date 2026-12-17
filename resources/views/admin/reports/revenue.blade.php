@extends('layouts.admin')
@section('title', 'Laporan Pendapatan')
@section('breadcrumb', 'Laporan Keuangan')
@section('hide-admin-title', '1')
@push('scripts')
<script src="{{ asset('js/revenue-report.js') }}" defer></script>
@endpush
@section('content')
<div class="financial-report revenue-report">
    <x-financial-report-heading title="Laporan Pendapatan" :filters="$filters" :schedule="$selectedSchedule" date-basis="Tanggal jurnal pengakuan"/>
    <form class="panel reservation-filters report-filters revenue-filters" method="GET" action="{{ route('admin.reports.revenue') }}">
        <div class="form-field"><label for="revenue-schedule">Acara / Jadwal</label>
            <select id="revenue-schedule" name="schedule_id"><option value="">Semua Jadwal</option>
                @foreach($schedules as $schedule)
                    <option value="{{ $schedule->id }}" @selected((int) ($filters['schedule_id'] ?? 0) === $schedule->id)>{{ $schedule->title }} · {{ $schedule->date->format('d/m/Y') }}</option>
                @endforeach
            </select>
        </div>
        <x-form-field name="from" label="Dari" type="date" :value="$filters['from'] ?? ''" :use-old="false" min="1900-01-01" max="9999-12-31"/>
        <x-form-field name="to" label="Sampai" type="date" :value="$filters['to'] ?? ''" :use-old="false" min="1900-01-01" max="9999-12-31"/>
        <div class="form-field"><label for="revenue-search">Cari kode reservasi / pembeli</label><input id="revenue-search" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="Kode atau nama pembeli"></div>
        <button class="button" type="submit">Terapkan</button>
        <a class="text-link report-reset" href="{{ route('admin.reports.revenue') }}">Reset</a>
    </form>
    <section class="panel management-table">
        <div class="table-scroll" role="region" aria-label="Tabel Laporan Pendapatan" tabindex="0">
            <table class="event-table revenue-report-table">
                <thead><tr><th scope="col">Tanggal Pengakuan</th><th scope="col">Kode Reservasi</th><th scope="col">Acara / Jadwal</th><th scope="col">Pembeli</th><th scope="col">Jumlah Tiket</th><th scope="col">Pendapatan Diakui</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                @forelse($revenues as $journal)
                    @php($detailUrl = route('admin.reports.revenue.show', ['journal' => $journal->id, ...$filters]))
                    <tr>
                        <td>{{ $journal->entry_date->format('d/m/Y') }}</td>
                        <td><a class="text-link" href="{{ $detailUrl }}">{{ $journal->reservation?->code ?? 'Reservasi tidak tersedia' }}</a></td>
                        <td>
                            @if($journal->schedule)
                                <button class="revenue-name-link" type="button" data-report-dialog="revenue-schedule-{{ $journal->schedule->id }}" aria-label="Ringkasan acara {{ $journal->schedule->title }}">{{ $journal->schedule->title }}</button>
                                <small>{{ ($journal->schedule->occurred_on ?? $journal->schedule->date)->format('d/m/Y') }} · {{ $journal->schedule->location }}</small>
                            @else
                                <span>Jadwal tidak tersedia</span><small>Rujuk jurnal {{ $journal->reference }}</small>
                            @endif
                        </td>
                        <td>{{ $journal->reservation?->buyer_name ?? 'Pembeli tidak tersedia' }}<small>{{ $journal->reservation?->buyer_email }}{{ $journal->reservation?->buyer_whatsapp ? ' · '.$journal->reservation->buyer_whatsapp : '' }}</small></td>
                        <td>{{ $journal->reservation?->quantity ?? '—' }}</td>
                        <td class="col-amount">Rp {{ number_format($journal->recognized_amount, 0, ',', '.') }}</td>
                        <td><a class="icon-button record-action" href="{{ $detailUrl }}" title="Lihat Detail" aria-label="Lihat Detail pendapatan {{ $journal->reference }}"><x-icon name="eye" size="16"/></a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="report-empty">
                        @if($revenues->total() > 0)
                            <strong>Halaman ini tidak berisi transaksi.</strong><p>Kembali ke halaman pertama untuk melihat hasil filter.</p>
                        @elseif(!empty($filters['q']))
                            <strong>Pencarian tidak menemukan hasil.</strong><p>Periksa kode reservasi atau nama pembeli, lalu coba lagi.</p>
                        @else
                            <strong>Belum ada pendapatan diakui pada periode ini.</strong><p>Uang muka dan pembayaran Sandbox tidak masuk laporan operasional.</p>
                        @endif
                    </td></tr>
                @endforelse
                </tbody>
                <tfoot><tr><th colspan="5" scope="row">Total seluruh hasil filter</th><td class="col-amount">Rp {{ number_format($totals['recognized'], 0, ',', '.') }}</td><td>{{ number_format($totals['count'], 0, ',', '.') }} transaksi</td></tr></tfoot>
            </table>
        </div>
    </section>
    <div class="revenue-result-footer"><p>Menampilkan {{ $revenues->firstItem() ?? 0 }}–{{ $revenues->lastItem() ?? 0 }} dari {{ number_format($revenues->total(), 0, ',', '.') }} transaksi.</p><x-pagination :paginator="$revenues"/></div>
    <p class="report-caption">Satu baris adalah satu jurnal pengakuan pendapatan. Periode memakai tanggal jurnal pengakuan, termasuk kedua batas. Total mencakup semua halaman. Uang muka dan transaksi Sandbox tidak dihitung sebagai pendapatan operasional.</p>
    @foreach($reportSchedules as $schedule)
        <dialog id="revenue-schedule-{{ $schedule->id }}" class="confirmation-dialog revenue-dialog" aria-labelledby="revenue-schedule-title-{{ $schedule->id }}">
            <h2 id="revenue-schedule-title-{{ $schedule->id }}">Ringkasan Acara</h2>
            <dl class="revenue-facts">
                <div><dt>Nama acara</dt><dd>{{ $schedule->title }}</dd></div>
                <div><dt>Kategori</dt><dd>{{ $schedule->master?->categoryName() ?: $schedule->category }}</dd></div>
                <div><dt>Status jadwal</dt><dd>{{ $schedule->statusLabel() }}{{ $schedule->completed_at ? ' · Terlaksana' : '' }}</dd></div>
                <div><dt>Tanggal pelaksanaan</dt><dd>{{ ($schedule->occurred_on ?? $schedule->date)->format('d/m/Y') }}</dd></div>
                <div><dt>Jam</dt><dd>{{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }} WIB</dd></div>
                <div><dt>Lokasi</dt><dd>{{ $schedule->location }}</dd></div>
                <div><dt>Harga jadwal</dt><dd>Rp {{ number_format($schedule->price, 0, ',', '.') }} / tiket</dd></div>
                <div><dt>Kapasitas</dt><dd>{{ $schedule->capacity }} tiket · {{ $schedule->publicAvailableSeats() }} bisa dipesan menurut status dan jadwal saat ini</dd></div>
            </dl>
            <div class="form-actions"><button class="button outline" type="button" data-dialog-close>Tutup</button><a class="button" href="{{ route('admin.schedules.show', $schedule) }}">Detail Jadwal</a></div>
        </dialog>
    @endforeach
</div>
@endsection
