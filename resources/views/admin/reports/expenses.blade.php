@extends('layouts.admin')
@section('title', 'Laporan Beban')
@section('breadcrumb', 'Laporan Keuangan')
@section('hide-admin-title', '1')
@section('content')
<div class="financial-report expense-financial-report">
    <x-financial-report-heading title="Laporan Beban" :filters="$filters" :schedule="$selectedSchedule" date-basis="Tanggal pembayaran aktual"/>
    <form class="panel reservation-filters report-filters expense-report-filters" method="GET" action="{{ route('admin.reports.expenses') }}">
        <div class="form-field"><label for="expense-report-schedule">Acara / Jadwal</label><select id="expense-report-schedule" name="schedule_id"><option value="">Semua Jadwal</option>@foreach($schedules as $schedule)<option value="{{ $schedule->id }}" @selected((int) ($filters['schedule_id'] ?? 0) === $schedule->id)>{{ $schedule->title }} · {{ $schedule->date->format('d/m/Y') }}</option>@endforeach</select></div>
        <div class="form-field"><label for="expense-report-account">Akun Beban</label><select id="expense-report-account" name="account_id"><option value="">Semua Akun Beban</option>@foreach($expenseAccounts as $account)<option value="{{ $account->id }}" @selected((int) ($filters['account_id'] ?? 0) === $account->id)>{{ $account->code }} · {{ $account->name }}{{ $account->is_active ? '' : ' (Nonaktif)' }}</option>@endforeach</select></div>
        <x-form-field name="from" label="Dibayar Dari" type="date" :value="$filters['from'] ?? ''" :use-old="false" min="1900-01-01" max="9999-12-31"/>
        <x-form-field name="to" label="Dibayar Sampai" type="date" :value="$filters['to'] ?? ''" :use-old="false" min="1900-01-01" max="9999-12-31"/>
        @if(!empty($filters['group']))<input type="hidden" name="group" value="{{ $filters['group'] }}">@endif
        <button class="button" type="submit">Terapkan</button><a class="text-link report-reset" href="{{ route('admin.reports.expenses') }}">Reset</a>
    </form>
    @if(!empty($filters['group']))<p class="report-caption">Filter kelompok dari tautan lama masih aktif: {{ \App\Models\Account::GROUPS[$filters['group']] }}. Gunakan Reset untuk menghapusnya.</p>@endif
    <div class="expense-report-actions"><p>Hanya realisasi <strong>Diposting</strong> yang dihitung. Draf dan estimasi tidak menjadi beban aktual.</p><a class="button" href="{{ route('admin.expenses.create', $reportContext) }}">+ Tambah Realisasi Beban</a></div>
    <section class="panel management-table">
        <div class="table-scroll" role="region" aria-label="Tabel Laporan Beban" tabindex="0">
            <table class="event-table expense-report-table">
                <thead><tr><th scope="col">Tanggal Dibayar</th><th scope="col">Referensi Beban</th><th scope="col">Acara / Jadwal</th><th scope="col">Akun Beban</th><th scope="col">Keterangan</th><th scope="col">Sumber Dana</th><th scope="col">Aktual Dibayar</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                @forelse($expenses as $expense)
                    @php($detailUrl = route('admin.expenses.show', ['expense' => $expense->id, ...$reportContext]))
                    <tr>
                        <td>{{ $expense->paid_on->format('d/m/Y') }}</td>
                        <td><a class="text-link" href="{{ $detailUrl }}">{{ $expense->reference }}</a></td>
                        <td>{{ $expense->schedule?->title ?? 'Jadwal tidak tersedia' }}<small>{{ $expense->schedule?->date?->format('d/m/Y') }}{{ $expense->schedule?->location ? ' · '.$expense->schedule->location : '' }}</small></td>
                        <td>{{ $expense->reportAccount ? $expense->reportAccount->account_code.' · '.$expense->reportAccount->account_name : 'Snapshot akun tidak tersedia' }}</td>
                        <td>{{ $expense->description }}</td>
                        <td>{{ $expense->reportFundingAccount ? $expense->reportFundingAccount->account_code.' · '.$expense->reportFundingAccount->account_name : 'Snapshot sumber dana tidak tersedia' }}</td>
                        <td class="col-amount">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                        <td><a class="icon-button record-action" href="{{ $detailUrl }}" title="Lihat Detail" aria-label="Lihat Detail beban {{ $expense->reference }}"><x-icon name="eye" size="16"/></a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="report-empty">
                        @if($expenses->total() > 0)
                            <strong>Halaman ini tidak berisi transaksi.</strong><p>Kembali ke halaman pertama untuk melihat hasil filter.</p>
                        @else
                            <strong>Belum ada beban Diposting yang sesuai.</strong><p>Tidak ada realisasi Diposting pada periode dan filter yang dipilih.</p>
                        @endif
                    </td></tr>
                @endforelse
                </tbody>
                <tfoot><tr><th colspan="6" scope="row">Total seluruh hasil filter</th><td class="col-amount">Rp {{ number_format($totals['actual'], 0, ',', '.') }}</td><td>{{ number_format($totals['count'], 0, ',', '.') }} realisasi</td></tr></tfoot>
            </table>
        </div>
    </section>
    <div class="expense-report-footer"><p>Menampilkan {{ $expenses->firstItem() ?? 0 }}–{{ $expenses->lastItem() ?? 0 }} dari {{ number_format($expenses->total(), 0, ',', '.') }} realisasi.</p><x-pagination :paginator="$expenses"/></div>
    <p class="report-caption">Satu baris adalah satu realisasi Diposting. Periode memakai tanggal dibayar, termasuk kedua batas; total mencakup semua halaman. Jurnal Umum dan Buku Besar memakai tanggal jurnal, sehingga hasil periode dapat berbeda jika tanggal tersebut tidak sama.</p>
</div>
@endsection
