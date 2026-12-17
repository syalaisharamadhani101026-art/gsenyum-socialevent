@extends('layouts.admin')
@section('title', 'Buku Besar')
@section('breadcrumb', 'Laporan Keuangan')
@section('hide-admin-title', '1')
@section('content')
<div class="financial-report">
<x-financial-report-heading title="Buku Besar" :filters="$filters" :schedule="$selectedSchedule"/>
<x-report-filters :action="route('admin.reports.ledger')" :filters="$filters" :schedules="$schedules" :accounts="$accounts"/>
@if($account)
    <x-ledger-account :account="$account" :lines="$lines" :opening="$opening" :closing="$closing" :totals="$totals" :page-opening="$pageOpening" :filters="$filters" :total-count="$lines->total()"/>
@else
    @forelse($accountSections as $section)
        <x-ledger-account :account="$section" :lines="$section->journalLines" :opening="$section->opening" :closing="$section->closing" :totals="['debit' => $section->period_debit, 'credit' => $section->period_credit]" :page-opening="$section->opening" :filters="$filters" :preview="true" :total-count="$section->period_count" :detail-url="route('admin.reports.ledger', [...\Illuminate\Support\Arr::except($filters, ['account_id', 'page']), 'account_id' => $section->id])"/>
    @empty
        @if($accountSections->total() === 0)
            <section class="panel report-empty"><h3>Tidak ada mutasi atau saldo pada periode ini.</h3><p>Sesuaikan periode atau jadwal untuk melihat jurnal Social Event yang tercatat.</p></section>
        @else
            <section class="panel report-empty"><h3>Tidak ada akun pada halaman ini.</h3><a class="text-link" href="{{ route('admin.reports.ledger', \Illuminate\Support\Arr::except($filters, ['page'])) }}">Kembali ke halaman pertama</a></section>
        @endif
    @endforelse
    <x-pagination :paginator="$accountSections"/>
    @if($accountSections->total() > 0)<p class="report-caption">{{ $accountSections->total() }} akun dengan mutasi atau saldo awal. Setiap halaman memuat maksimal {{ \App\Support\AccountingReports::LEDGER_ACCOUNTS_PER_PAGE }} akun dan {{ \App\Support\AccountingReports::LEDGER_PREVIEW_LINES }} mutasi awal per akun. Pilih satu akun untuk membuka seluruh mutasinya.</p>@endif
@endif
<p class="report-caption">Saldo berasal dari jurnal Social Event yang tercatat di aplikasi, bukan saldo keseluruhan hotel. Saldo awal dihitung sebelum awal periode dan terpisah dari mutasi. D = Debit · K = Kredit.</p>
</div>
@endsection
