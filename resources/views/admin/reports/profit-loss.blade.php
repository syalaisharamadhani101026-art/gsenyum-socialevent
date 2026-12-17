@extends('layouts.admin')
@section('title', 'Laba Rugi')
@section('breadcrumb', 'Laporan Keuangan')
@section('hide-admin-title', '1')
@section('content')
<div class="financial-report">
<x-financial-report-heading title="Laba Rugi" :filters="$filters" :schedule="$selectedSchedule"/>
<x-report-filters :action="route('admin.reports.profit-loss')" :filters="$filters" :schedules="$schedules"/>
@if(! $complete)
    <section class="panel form-section pl-incomplete-alert" role="alert">
        <h3>Pemetaan beban belum lengkap</h3>
        <p>Ada akun beban diposting yang kelompoknya belum dikenali. Laba kotor dan laba operasional belum dapat ditetapkan sampai pemetaan sumber diperiksa oleh Accounting.</p>
        <div class="table-scroll">
            <table class="event-table">
                <thead>
                    <tr>
                        <th>Kode / Nama Akun</th>
                        <th>Kelompok pada Jurnal</th>
                        <th>Nominal Belum Terpetakan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($unmappedAccounts as $account)
                        <tr>
                            <td>{{ $account['account_code'] }} · {{ $account['account_name'] }}</td>
                            <td>{{ $account['account_group'] ?: 'Belum tersedia' }}</td>
                            <td class="nowrap">Rp {{ number_format($account['amount'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2">Total beban belum terpetakan</th>
                        <th>Rp {{ number_format($totals['unmapped'], 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
@endif
@if($empty)
    <section class="panel empty-state">
        <h2>Belum ada jurnal pendapatan atau beban yang sesuai</h2>
        <p>Seluruh total pada periode dan jadwal ini adalah nol. Sesuaikan filter untuk melihat aktivitas Social Event yang sudah diposting.</p>
    </section>
@endif
<section class="panel profit-loss-statement" aria-label="Laba rugi Social Event">
    <div class="table-scroll" role="region" aria-label="Tabel Laba Rugi" tabindex="0">
        <table class="event-table profit-loss-table">
            <thead><tr><th scope="col">Uraian Akun</th><th scope="col">Nominal</th></tr></thead>
            <tbody>
                <tr class="report-section-row">
                    <th colspan="2">Pendapatan Tiket Social Event</th>
                </tr>
                @foreach($revenueAccounts as $account)
                    <tr class="pl-detail-row">
                        <td class="pl-account-name">{{ $account['account_code'] }} · {{ $account['account_name'] }}</td>
                        <td class="nowrap">Rp {{ number_format($account['amount'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="report-total-row">
                    <th>Total Pendapatan Tiket Social Event</th>
                    <td id="profit-revenue">Rp {{ number_format($totals['revenue'], 0, ',', '.') }}</td>
                </tr>

                <tr class="report-section-row">
                    <th colspan="2">Dikurangi Beban Langsung Acara</th>
                </tr>
                @forelse($directAccounts as $account)
                    <tr class="pl-detail-row pl-expense-row">
                        <td class="pl-account-name">{{ $account['account_code'] }} · {{ $account['account_name'] }}</td>
                        <td class="nowrap">Rp {{ number_format($account['amount'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr class="pl-detail-row">
                        <td>Belum ada beban langsung diposting</td>
                        <td>Rp 0</td>
                    </tr>
                @endforelse
                <tr class="report-total-row">
                    <th>Total Beban Langsung Acara</th>
                    <td id="profit-direct">Rp {{ number_format($totals['direct'], 0, ',', '.') }}</td>
                </tr>

                <tr class="report-profit-row">
                    <th>Laba Kotor Acara</th>
                    <td id="gross-profit">{{ $complete ? 'Rp '.number_format($totals['gross_profit'], 0, ',', '.') : 'Belum lengkap' }}</td>
                </tr>

                <tr class="report-section-row">
                    <th colspan="2">Dikurangi Beban Operasional Acara</th>
                </tr>
                @forelse($operatingAccounts as $account)
                    <tr class="pl-detail-row pl-expense-row">
                        <td class="pl-account-name">{{ $account['account_code'] }} · {{ $account['account_name'] }}</td>
                        <td class="nowrap">Rp {{ number_format($account['amount'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr class="pl-detail-row">
                        <td>Belum ada beban operasional diposting</td>
                        <td>Rp 0</td>
                    </tr>
                @endforelse
                <tr class="report-total-row">
                    <th>Total Beban Operasional Acara</th>
                    <td id="profit-operating">Rp {{ number_format($totals['operating'], 0, ',', '.') }}</td>
                </tr>

                <tr class="report-profit-row report-profit-final">
                    <th>Laba Operasional Social Event</th>
                    <td id="operating-profit">{{ $complete ? 'Rp '.number_format($totals['operating_profit'], 0, ',', '.') : 'Belum lengkap' }}@if($complete && $totals['operating_profit'] < 0)<small>Rugi operasional</small>@endif</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
<p class="report-caption">Pendapatan dan beban aktual berdasarkan tanggal efektif jurnal diposting. Estimasi dan transaksi Sandbox tidak masuk perhitungan. Kelompok serta identitas historis akun mengikuti jurnal, termasuk akun yang sekarang nonaktif. Seluruh rincian dan subtotal mencakup hasil filter lengkap.</p>
</div>
@endsection
