@extends('layouts.admin')
@section('title', 'Detail Jurnal')
@section('breadcrumb', 'Laporan Keuangan / Jurnal Umum')
@section('hide-admin-title', '1')
@section('content')
<div class="financial-report journal-detail">
<header class="financial-report-heading"><span class="report-readonly">Baca saja</span><p class="report-hotel">Grand Senyum Hotel Yogyakarta</p><h1>Detail Jurnal</h1><p class="report-period">Tanggal jurnal: <strong>{{ $journal->entry_date->format('d/m/Y') }}</strong></p><p class="report-context">{{ $journal->reference }} · {{ $journal->kindLabel() }}</p></header>
<p class="journal-detail-back"><a class="text-link" href="{{ $returnUrl }}">← Kembali ke {{ $returnLabel }}</a></p>
<section class="panel form-section journal-detail-facts"><dl class="reservation-facts">
<div><dt>Tanggal jurnal</dt><dd>{{ $journal->entry_date->format('d/m/Y') }}</dd></div><div><dt>Keterangan</dt><dd>{{ $journal->description }}</dd></div>
@if($journal->schedule)<div><dt>Jadwal sumber</dt><dd><a class="text-link" href="{{ route('admin.schedules.show', $journal->schedule) }}">{{ $journal->schedule->title }}</a></dd></div>@else<div><dt>Sumber</dt><dd>Fixture saldo awal Bank demo Oktober 2026, tanpa jadwal atau transaksi gateway.</dd></div>@endif
@if($journal->expense)<div><dt>Realisasi sumber</dt><dd><a class="text-link" href="{{ route('admin.expenses.show', $journal->expense) }}#expense-journal">{{ $journal->expense->reference }}</a></dd></div>@endif
@if($journal->reservation)<div><dt>Reservasi sumber</dt><dd><a class="text-link" href="{{ route('admin.reservations.show', $journal->reservation) }}#reservation-detail">{{ $journal->reservation->code }}</a></dd></div>@endif
@if($journal->payment)<div><dt>Pembayaran terverifikasi</dt><dd>{{ $journal->payment->order_id }}<br>{{ $journal->payment->provider_transaction_id }} · {{ $journal->payment->provider_status }}<br>Lingkungan: {{ $journal->payment->environment }}<br>Efektif: {{ $journal->payment->effective_paid_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB<br>Nominal: Rp {{ number_format($journal->payment->amount, 0, ',', '.') }}</dd></div>@endif
@if($journal->advanceJournal)<div><dt>Jurnal uang muka sumber</dt><dd><a class="text-link" href="{{ route('admin.journals.show', $journal->advanceJournal) }}">{{ $journal->advanceJournal->reference }}</a></dd></div><div><dt>Acara terlaksana / dikonfirmasi</dt><dd>{{ $journal->schedule->occurred_on?->format('d/m/Y') }} / {{ $journal->schedule->completed_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB · {{ $journal->schedule->completedBy?->name }}</dd></div>@endif
<div><dt>Diposting oleh</dt><dd>{{ $journal->postedBy?->name ?? 'Verifikasi backend otomatis' }}</dd></div></dl></section>
<section class="panel management-table"><div class="table-scroll"><table class="event-table"><thead><tr><th>Tanggal</th><th>Kode / Nama Akun</th><th>Debit</th><th>Kredit</th></tr></thead><tbody>@foreach($journal->lines as $line)<tr><td>{{ $journal->entry_date->format('d/m/Y') }}</td><td>{{ $line->account_code }} · {{ $line->account_name }}</td><td>Rp {{ number_format($line->debit, 0, ',', '.') }}</td><td>Rp {{ number_format($line->credit, 0, ',', '.') }}</td></tr>@endforeach</tbody><tfoot><tr><th colspan="2">Total</th><th>Rp {{ number_format($journal->lines->sum('debit'), 0, ',', '.') }}</th><th>Rp {{ number_format($journal->lines->sum('credit'), 0, ',', '.') }}</th></tr></tfoot></table></div></section>
</div>
@endsection
