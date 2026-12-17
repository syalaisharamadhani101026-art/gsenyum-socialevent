@extends('layouts.admin')
@section('title', 'Detail Realisasi Beban')
@section('breadcrumb', $reportContext ? 'Laporan Keuangan / Laporan Beban' : 'Transaksi / Beban Acara')
@section('hide-admin-title', '1')
@section('content')
<div class="expense-workflow">
    <div class="management-heading"><div><h1>Detail Realisasi Beban</h1><p>{{ $expense->reference }} · {{ $expense->status === 'posted' ? 'Transaksi dan jurnal baca saja.' : 'Periksa pembayaran aktual dan akun sebelum posting.' }}</p></div><a class="text-link" href="{{ $returnUrl }}">{{ $reportContext ? 'Kembali ke Laporan Beban' : 'Kembali ke daftar' }}</a></div>
    <div class="expense-detail">
        <section class="panel form-section"><div class="form-section-heading"><h2>{{ $expense->schedule?->title ?? 'Jadwal tidak tersedia' }}</h2><x-expense-status :expense="$expense"/></div>
            <dl class="reservation-facts">
                <div><dt>Referensi Beban</dt><dd>{{ $expense->reference }}</dd></div>
                <div><dt>Jadwal acara</dt><dd>@if($expense->schedule){{ $expense->schedule->date->locale('id')->translatedFormat('j F Y') }} · {{ substr($expense->schedule->start_time, 0, 5) }}–{{ substr($expense->schedule->end_time, 0, 5) }} WIB · {{ $expense->schedule->location }}<br><a class="text-link" href="{{ route('admin.schedules.show', $expense->schedule) }}">Lihat Jadwal</a>@else Tidak tersedia @endif</dd></div>
                <div><dt>Tanggal Dibayar</dt><dd>{{ $expense->paid_on->locale('id')->translatedFormat('j F Y') }}</dd></div>
                <div><dt>Keterangan</dt><dd class="preserve-lines">{{ $expense->description }}</dd></div>
                <div><dt>Akun Beban</dt><dd>{{ $expenseLine ? $expenseLine->account_code.' · '.$expenseLine->account_name : ($expense->status === 'draft' ? $expense->expenseAccount?->code.' · '.$expense->expenseAccount?->name : 'Snapshot jurnal tidak tersedia') }}</dd></div>
                <div><dt>Kelompok Beban</dt><dd>{{ $expenseLine ? (\App\Models\Account::GROUPS[$expenseLine->account_group] ?? $expenseLine->account_group) : ($expense->status === 'draft' ? $expense->expenseAccount?->groupLabel() : 'Snapshot jurnal tidak tersedia') }}</dd></div>
                <div><dt>Dibayar Dari</dt><dd>{{ $fundingLine ? $fundingLine->account_code.' · '.$fundingLine->account_name : ($expense->status === 'draft' ? $expense->fundingAccount?->code.' · '.$expense->fundingAccount?->name : 'Snapshot jurnal tidak tersedia') }}</dd></div>
                <div><dt>Aktual Dibayar</dt><dd><strong>Rp {{ number_format($expense->amount, 0, ',', '.') }}</strong></dd></div>
                <div><dt>Acuan Estimasi</dt><dd>{{ $expense->estimate_name ?? 'Beban tambahan tanpa estimasi' }}@if($expense->estimate_amount !== null)<br>Rp {{ number_format($expense->estimate_amount, 0, ',', '.') }}@endif</dd></div>
                <div><dt>Selisih Aktual – Estimasi</dt><dd>{{ $expense->estimate_amount !== null ? 'Rp '.number_format($expense->amount - $expense->estimate_amount, 0, ',', '.') : '— (tanpa estimasi)' }}</dd></div>
                <div><dt>Status</dt><dd>{{ $expense->statusLabel() }}</dd></div>
                @if($expense->posted_at)<div><dt>Waktu Posting</dt><dd>{{ $expense->posted_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · {{ $expense->postedBy?->name ?? 'Admin tidak tersedia' }}</dd></div>@endif
                <div><dt>Nomor Jurnal</dt><dd>@if($expense->journal)<a class="text-link" href="{{ route('admin.journals.show', ['journal' => $expense->journal->id, ...$reportFilters, 'report' => $reportContext ? 'expenses' : 'journal']) }}">{{ $expense->journal->reference }}</a>@else Belum tersedia @endif</dd></div>
            </dl>
            @if($expense->status === 'draft')
                <div class="form-actions"><a class="button outline" href="{{ route('admin.expenses.edit', ['expense' => $expense, ...$reportContext]) }}">Edit Draf</a></div>
                <form class="expense-post-form" method="POST" action="{{ route('admin.expenses.post', ['expense' => $expense, ...$reportContext]) }}" data-confirm-title="Posting realisasi beban?" data-confirm-message="Biaya sudah dibayar. Posting membuat jurnal debit beban dan kredit Kas/Bank; setelah itu transaksi menjadi baca saja.">@csrf<label class="confirmation-checkbox"><input type="checkbox" name="confirm_paid" value="1" required> Saya memastikan biaya sebesar Rp {{ number_format($expense->amount, 0, ',', '.') }} sudah dibayar pada {{ $expense->paid_on->format('d/m/Y') }} dari sumber dana yang tercantum.</label><button class="button" type="submit">Posting Realisasi</button></form>
            @endif
        </section>
        <section id="expense-journal" class="panel form-section"><h2>Jurnal Beban</h2>
            @if($expense->journal)
                <p class="form-help">{{ $expense->journal->reference }} · Tanggal jurnal {{ $expense->journal->entry_date->format('d/m/Y') }}. Identitas akun di bawah adalah snapshot saat posting.</p>
                <div class="table-scroll" role="region" tabindex="0" aria-label="Baris jurnal beban"><table class="event-table expense-journal-table"><thead><tr><th>Tanggal</th><th>Akun</th><th>Debit</th><th>Kredit</th></tr></thead><tbody>@foreach($expense->journal->lines as $line)<tr><td>{{ $expense->journal->entry_date->format('d/m/Y') }}</td><td>{{ $line->account_code }} · {{ $line->account_name }}</td><td class="nowrap">Rp {{ number_format($line->debit, 0, ',', '.') }}</td><td class="nowrap">Rp {{ number_format($line->credit, 0, ',', '.') }}</td></tr>@endforeach</tbody><tfoot><tr><th colspan="2">Total seimbang</th><th class="nowrap">Rp {{ number_format($expense->journal->lines->sum('debit'), 0, ',', '.') }}</th><th class="nowrap">Rp {{ number_format($expense->journal->lines->sum('credit'), 0, ',', '.') }}</th></tr></tfoot></table></div>
            @else
                <p class="form-help">{{ $expense->status === 'draft' ? 'Draf belum membentuk jurnal. Jurnal baru dibuat setelah konfirmasi biaya sudah dibayar dan Posting berhasil.' : 'Jurnal untuk realisasi Diposting ini tidak tersedia; perlu ditinjau oleh admin.' }}</p>
            @endif
        </section>
    </div>
</div>
@if($expense->status === 'draft')<x-confirmation-dialog/>@endif
@endsection
