@extends('layouts.admin')
@section('title', 'Jurnal Umum')
@section('breadcrumb', 'Laporan Keuangan')
@section('hide-admin-title', '1')
@section('content')
<div class="financial-report">
<x-financial-report-heading title="Jurnal Umum" :filters="$filters" :schedule="$selectedSchedule"/>
<x-report-filters :action="route('admin.reports.journal')" :filters="$filters" :schedules="$schedules"/>
<section class="panel management-table">
<div class="table-scroll" role="region" aria-label="Tabel Jurnal Umum" tabindex="0">
<table class="event-table journal-report-table">
    <thead><tr><th class="col-date" scope="col">Tanggal</th><th class="col-journal" scope="col">No. Jurnal</th><th class="col-ref" scope="col">Ref</th><th class="col-account" scope="col">Akun</th><th class="col-debit" scope="col">Debit</th><th class="col-kredit" scope="col">Kredit</th></tr></thead>
    @forelse($journals as $journal)
    <tbody class="journal-group">
        @foreach($journal->lines as $line)
        <tr @class(['journal-first-line' => $loop->first])>
            @if($loop->first)
            <td rowspan="{{ $journal->lines->count() }}" class="col-date">{{ $journal->entry_date->format('d/m/Y') }}</td>
            <td rowspan="{{ $journal->lines->count() }}" class="col-journal"><a class="text-link report-reference" href="{{ route('admin.journals.show', ['journal' => $journal->id, ...$filters, 'report' => 'journal']) }}">{{ $journal->reference }}</a><small>{{ $journal->kindLabel() }}</small></td>
            <td rowspan="{{ $journal->lines->count() }}" class="col-ref">
                @if($journal->expense)<a class="text-link report-reference" href="{{ route('admin.expenses.show', ['expense' => $journal->event_expense_id, ...$filters]) }}#expense-journal">{{ $journal->expense->reference }}</a>
                @elseif($journal->reservation)<a class="text-link report-reference" href="{{ route('admin.reservations.show', ['reservation' => $journal->reservation_id, ...$filters]) }}#reservation-detail">{{ $journal->reservation->code }}</a>
                @else<span class="report-reference">{{ $journal->reference }}</span>@endif
                <small>{{ $journal->schedule?->title ?? 'Saldo awal fixture demo' }}</small>
            </td>
            @endif
            <td @class(['col-account', 'journal-credit-line' => $line->credit > 0])>{{ $line->account_code }} — {{ $line->account_name }}</td>
            <td class="col-debit">{{ $line->debit ? 'Rp '.number_format($line->debit, 0, ',', '.') : '—' }}</td>
            <td class="col-kredit">{{ $line->credit ? 'Rp '.number_format($line->credit, 0, ',', '.') : '—' }}</td>
        </tr>
        @endforeach
    </tbody>
    @empty
    <tbody><tr><td colspan="6" class="report-empty"><strong>Belum ada jurnal yang sesuai</strong><p>Tidak ada jurnal diposting pada periode dan jadwal yang dipilih.</p></td></tr></tbody>
    @endforelse
    <tfoot><tr><th colspan="4" scope="row">Total seluruh hasil filter</th><td class="col-debit" id="journal-debit-total">Rp {{ number_format($totals['debit'], 0, ',', '.') }}</td><td class="col-kredit" id="journal-credit-total">Rp {{ number_format($totals['credit'], 0, ',', '.') }}</td></tr></tfoot>
</table>
</div>
</section>
<p class="report-caption">{{ number_format($journals->total(), 0, ',', '.') }} jurnal. Total Debit dan Total Kredit mencakup seluruh hasil filter pada semua halaman. Satu jurnal ditampilkan utuh bersama pasangan debit dan kreditnya.</p>
<x-pagination :paginator="$journals"/>
</div>
@endsection
