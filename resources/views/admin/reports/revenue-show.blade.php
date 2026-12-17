@extends('layouts.admin')
@section('title', 'Detail Pendapatan')
@section('breadcrumb', 'Laporan Keuangan')
@section('hide-admin-title', '1')
@push('scripts')
<script src="{{ asset('js/revenue-report.js') }}" defer></script>
@endpush
@section('content')
<div class="financial-report revenue-report revenue-detail">
    <x-financial-report-heading title="Detail Pendapatan" :filters="$filters" :schedule="$selectedSchedule" date-basis="Tanggal jurnal pengakuan"/>
    <p class="revenue-back"><a class="text-link" href="{{ $returnUrl }}">← Kembali ke Laporan Pendapatan</a></p>
    <section class="panel revenue-detail-summary">
        <h2>Pengakuan Pendapatan</h2>
        <dl class="revenue-facts">
            <div><dt>Nomor jurnal</dt><dd><button type="button" class="revenue-name-link" data-report-dialog="revenue-journal-{{ $revenue->id }}">{{ $revenue->reference }}</button></dd></div>
            <div><dt>Tanggal pengakuan</dt><dd>{{ $revenue->entry_date->format('d/m/Y') }}</dd></div>
            <div><dt>Pendapatan diakui</dt><dd>Rp {{ number_format($revenue->recognized_amount, 0, ',', '.') }}</dd></div>
            <div><dt>Status pencatatan</dt><dd>{{ $revenue->payment?->accountingLabel('revenue') ?? 'Sumber pembayaran tidak tersedia' }}</dd></div>
            <div><dt>Jurnal uang muka sumber</dt><dd>@if($revenue->advanceJournal)<button type="button" class="revenue-name-link" data-report-dialog="revenue-journal-{{ $revenue->advanceJournal->id }}">{{ $revenue->advanceJournal->reference }}</button>@else Tidak tersedia @endif</dd></div>
        </dl>
    </section>
    @if($revenue->reservation && $revenue->schedule)
        <div class="admin-order"><x-reservation-details :reservation="$revenue->reservation" :internal-readonly="true"/></div>
        <section class="panel revenue-detail-summary">
            <h2>Acara dan Pembayaran</h2>
            <dl class="revenue-facts">
                <div><dt>Kategori</dt><dd>{{ $revenue->schedule->master?->categoryName() ?: $revenue->schedule->category }}</dd></div>
                <div><dt>Pelaksanaan</dt><dd>{{ ($revenue->schedule->occurred_on ?? $revenue->schedule->date)->format('d/m/Y') }} · {{ substr($revenue->schedule->start_time, 0, 5) }}–{{ substr($revenue->schedule->end_time, 0, 5) }} WIB</dd></div>
                <div><dt>Harga transaksi</dt><dd>Rp {{ number_format($revenue->reservation->unit_price, 0, ',', '.') }} / tiket</dd></div>
                <div><dt>Total pesanan</dt><dd>Rp {{ number_format($revenue->reservation->total, 0, ',', '.') }}</dd></div>
                <div><dt>Nilai pembayaran terverifikasi</dt><dd>{{ $revenue->payment ? 'Rp '.number_format($revenue->payment->amount, 0, ',', '.') : 'Tidak tersedia' }}</dd></div>
                <div><dt>Status pembayaran</dt><dd>{{ $revenue->payment?->statusLabel() ?? 'Tidak tersedia' }}</dd></div>
                <div><dt>Tanggal pembayaran efektif</dt><dd>{{ $revenue->payment?->effective_paid_at ? $revenue->payment->effective_paid_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB' : 'Tidak tersedia' }}</dd></div>
                <div><dt>Detail acara</dt><dd><a class="text-link" href="{{ route('admin.schedules.show', $revenue->schedule) }}">Buka jadwal internal</a></dd></div>
            </dl>
        </section>
    @else
        <section class="panel revenue-detail-summary" role="status">
            <h2>Sumber transaksi tidak lengkap</h2>
            <p>Relasi reservasi atau jadwal tidak tersedia. Jurnal pengakuan tetap ditampilkan sesuai sumber pembukuan yang tersimpan.</p>
            <p>{{ $revenue->description }}</p>
        </section>
    @endif
    @foreach([$revenue->advanceJournal, $revenue] as $entry)
        @if($entry)
            <dialog id="revenue-journal-{{ $entry->id }}" class="confirmation-dialog revenue-dialog revenue-journal-dialog" aria-labelledby="revenue-journal-title-{{ $entry->id }}">
                <h2 id="revenue-journal-title-{{ $entry->id }}">{{ $entry->kindLabel() }}</h2>
                <dl class="revenue-facts">
                    <div><dt>Nomor jurnal</dt><dd>{{ $entry->reference }}</dd></div>
                    <div><dt>Tanggal</dt><dd>{{ $entry->entry_date->format('d/m/Y') }}</dd></div>
                    <div><dt>Keterangan</dt><dd>{{ $entry->description }}</dd></div>
                </dl>
                <div class="table-scroll" role="region" tabindex="0" aria-label="Baris jurnal {{ $entry->reference }}"><table class="event-table revenue-journal-table">
                    <thead><tr><th>Akun</th><th>Debit</th><th>Kredit</th></tr></thead>
                    <tbody>@forelse($entry->lines as $line)<tr><td>{{ $line->account_code }} · {{ $line->account_name }}</td><td>Rp {{ number_format($line->debit, 0, ',', '.') }}</td><td>Rp {{ number_format($line->credit, 0, ',', '.') }}</td></tr>@empty<tr><td colspan="3">Baris jurnal tidak tersedia.</td></tr>@endforelse</tbody>
                    <tfoot><tr><th>Total</th><td>Rp {{ number_format($entry->lines->sum('debit'), 0, ',', '.') }}</td><td>Rp {{ number_format($entry->lines->sum('credit'), 0, ',', '.') }}</td></tr></tfoot>
                </table></div>
                <div class="form-actions"><button class="button outline" type="button" data-dialog-close>Tutup</button><a class="text-link" href="{{ route('admin.journals.show', ['journal' => $entry->id, ...$filters, 'report' => 'revenue']) }}">Detail Jurnal Umum</a></div>
            </dialog>
        @endif
    @endforeach
</div>
@endsection
