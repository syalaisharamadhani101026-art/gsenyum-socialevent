@extends('layouts.admin')
@section('title', $expense->exists ? 'Edit Realisasi Beban' : 'Tambah Realisasi Beban')
@section('breadcrumb', $reportContext ? 'Laporan Keuangan / Laporan Beban' : 'Transaksi / Beban Acara')
@section('hide-admin-title', '1')
@push('scripts')<script src="{{ asset('js/expense-form.js') }}" defer></script>@endpush
@section('content')
<div class="expense-workflow">
    <div class="management-heading"><div><h1>{{ $expense->exists ? 'Edit Realisasi Beban' : 'Tambah Realisasi Beban' }}</h1><p>Simpan sebagai Draf, lalu periksa detail sebelum posting.</p></div><a class="text-link" href="{{ $returnUrl }}">{{ $reportContext ? 'Kembali ke Laporan Beban' : 'Kembali ke daftar' }}</a></div>
    @unless($expense->exists)
        <form class="panel master-picker" method="GET" action="{{ route('admin.expenses.create', $reportContext) }}">
            @foreach($reportContext as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
            <div class="form-field"><label for="schedule-picker">Acara / Jadwal</label><select id="schedule-picker" name="schedule_id" required><option value="">Pilih jadwal</option>@foreach($schedules as $schedule)<option value="{{ $schedule->id }}" @selected($selected?->id === $schedule->id)>{{ $schedule->title }} · {{ $schedule->date->format('d/m/Y') }}</option>@endforeach</select></div>
            <button class="button outline" type="submit">Tampilkan Estimasi</button>
        </form>
    @endunless
    @if($selected)
        @php
            $selectedEstimate = old('event_schedule_cost_id', $expense->exists ? $expense->event_schedule_cost_id : $estimateId);
            $selectedEstimate = is_scalar($selectedEstimate) ? (int) $selectedEstimate : null;
            $chosenCost = $selected->costs->firstWhere('id', $selectedEstimate);
            $amountValue = old('amount', $expense->amount);
            $amountDisplay = is_scalar($amountValue) ? (preg_match('/^[0-9]{1,12}$/D', (string) $amountValue) ? number_format((int) $amountValue, 0, ',', '.') : $amountValue) : '';
        @endphp
        <section class="panel form-section expense-estimates"><h2>{{ $selected->title }}</h2><p class="form-help">{{ $selected->date->locale('id')->translatedFormat('j F Y') }} · {{ $selected->location }}</p><h3>Estimasi Jadwal</h3>
            @if($selected->costs->isEmpty())<p class="form-help">Jadwal ini belum memiliki estimasi. Anda tetap dapat menambah beban lain.</p>
            @else<div class="table-scroll" role="region" tabindex="0" aria-label="Estimasi jadwal"><table class="event-table"><thead><tr><th>Nama Estimasi</th><th>Nominal Estimasi</th><th>Realisasi</th></tr></thead><tbody>@foreach($selected->costs as $cost)<tr><td>{{ $cost->name }}</td><td>Rp {{ number_format($cost->amount, 0, ',', '.') }}</td><td>@if($cost->expense)<a class="text-link" href="{{ route('admin.expenses.show', ['expense' => $cost->expense, ...$reportContext]) }}">{{ $cost->expense->reference }} · {{ $cost->expense->statusLabel() }}</a>@elseif(! $expense->exists)<a class="text-link" href="{{ route('admin.expenses.create', ['schedule_id' => $selected->id, 'estimate_id' => $cost->id, ...$reportContext]) }}">Buat Realisasi</a>@else Belum ada realisasi @endif</td></tr>@endforeach</tbody></table></div>@endif
        </section>
        <form class="management-form" data-rupiah-form method="POST" action="{{ $expense->exists ? route('admin.expenses.update', ['expense' => $expense, ...$reportContext]) : route('admin.expenses.store', $reportContext) }}">
            @csrf @if($expense->exists) @method('PUT') @endif
            <input type="hidden" name="event_schedule_id" value="{{ $selected->id }}">
            <section class="panel form-section"><h2>Realisasi Pembayaran</h2><div class="form-grid">
                <div class="form-field"><label for="expense-account-search">Cari akun beban</label><input id="expense-account-search" type="search" autocomplete="off" placeholder="Ketik kode atau nama akun" data-account-search="expense-account"><p class="form-help">Pilihan berasal dari COA beban aktif.</p></div>
                <div class="form-field"><label for="expense-account">Akun Beban <span aria-hidden="true">*</span></label><select name="expense_account_id" id="expense-account" required><option value="">Pilih akun beban aktif</option>@foreach($expenseAccounts as $account)<option value="{{ $account->id }}" @selected((int) old('expense_account_id', $expense->expense_account_id) === $account->id) @disabled(! $account->is_active)>{{ $account->code }} · {{ $account->name }}{{ ! $account->is_active ? ' (nonaktif; pilih akun lain)' : '' }}</option>@endforeach</select>@error('expense_account_id')<p class="field-error">{{ $message }}</p>@enderror</div>
                <x-form-field name="paid_on" label="Tanggal Dibayar" type="date" :value="$expense->paid_on?->format('Y-m-d') ?? now('Asia/Jakarta')->format('Y-m-d')" min="1900-01-01" :max="now('Asia/Jakarta')->format('Y-m-d')" required/>
                <x-form-field name="amount" label="Aktual Dibayar (Rp)" type="text" :value="$amountDisplay" :use-old="false" maxlength="30" inputmode="numeric" autocomplete="off" data-rupiah-input required placeholder="Contoh: 1.250.000"/>
                <div class="form-field"><label for="funding-account">Dibayar Dari <span aria-hidden="true">*</span></label><select name="funding_account_id" id="funding-account" required><option value="">Pilih Kas/Bank aktif</option>@foreach($fundingAccounts as $account)<option value="{{ $account->id }}" @selected((int) old('funding_account_id', $expense->funding_account_id) === $account->id) @disabled(! $account->is_active)>{{ $account->code }} · {{ $account->name }}{{ ! $account->is_active ? ' (nonaktif; pilih akun lain)' : '' }}</option>@endforeach</select>@error('funding_account_id')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-field"><label for="estimate">Acuan estimasi</label><select name="event_schedule_cost_id" id="estimate"><option value="">Beban tambahan (tanpa estimasi)</option>@foreach($selected->costs as $cost)<option value="{{ $cost->id }}" @selected($selectedEstimate === $cost->id) @disabled($cost->expense && $cost->expense->id !== $expense->id)>{{ $cost->name }} · Rp {{ number_format($cost->amount, 0, ',', '.') }}{{ $cost->expense && $cost->expense->id !== $expense->id ? ' (sudah direalisasi)' : '' }}</option>@endforeach</select>@error('event_schedule_cost_id')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="span-full"><x-form-field name="description" label="Keterangan" type="textarea" :value="$expense->description ?? $chosenCost?->name" maxlength="1000" rows="3" required/></div>
            </div><p class="form-help">Nominal rupiah bulat ditampilkan dengan pemisah ribuan. Estimasi tetap terpisah dari nominal jurnal; satu baris estimasi hanya dapat mempunyai satu realisasi.</p></section>
            <div class="form-actions"><a class="button outline" href="{{ $returnUrl }}">Batal</a><button class="button" type="submit">Simpan Draf</button></div>
        </form>
    @else
        <section class="panel empty-state"><h2>Pilih jadwal terlebih dahulu</h2><p>Estimasi dari jadwal akan ditampilkan di sini. Jika belum ada jadwal, buat melalui menu Penjualan Ticket Acara.</p></section>
    @endif
</div>
@endsection
