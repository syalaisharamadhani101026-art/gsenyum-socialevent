@extends('layouts.admin')
@section('title', 'Pemetaan Jurnal Social Event')
@section('breadcrumb', 'Master Data / Daftar Akun')
@section('content')
<div class="management-heading"><div><h2>Pemetaan Jurnal Social Event</h2><p>Pilih akun penerimaan, kewajiban, dan pendapatan secara eksplisit. Pemetaan ini tidak membuat jurnal atau memproses transaksi lama.</p></div><a class="text-link" href="{{ route('admin.accounts.index') }}">Daftar Akun</a></div>
<form class="management-form" method="POST" action="{{ route('admin.revenue-mapping.update') }}">@csrf @method('PUT')
<section class="panel form-section"><div class="form-grid">
@foreach(['receipt_account_id' => ['Dana dalam Penyelesaian Midtrans', \App\Models\Account::MIDTRANS_CLEARING], 'advance_account_id' => ['Uang Muka Pelanggan', \App\Models\Account::CUSTOMER_ADVANCE], 'revenue_account_id' => ['Pendapatan Tiket Social Event', \App\Models\Account::EVENT_REVENUE]] as $field => [$label, $group])
<div class="form-field"><label for="{{ $field }}">{{ $label }} *</label><select id="{{ $field }}" name="{{ $field }}" required><option value="">Pilih akun aktif</option>@foreach($accounts->where('group', $group) as $account)<option value="{{ $account->id }}" @selected(old($field, $mapping?->{$field}) == $account->id) @disabled(! $account->is_active)>{{ $account->code }} · {{ $account->name }}{{ $account->is_active ? '' : ' (Nonaktif)' }}</option>@endforeach</select>@error($field)<p class="field-error">{{ $message }}</p>@enderror</div>
@endforeach
</div><p class="form-help">Pembayaran berhasil belum membuktikan pencairan ke rekening hotel. Penerimaan dicatat pada Dana dalam Penyelesaian Midtrans, bukan Bank. Transaksi Sandbox tidak masuk pembukuan operasional.</p></section>
<div class="form-actions"><button class="button" type="submit">Simpan Pemetaan</button></div></form>
<section id="pemrosesan-jurnal" class="panel form-section">
    <h2>Pemrosesan Jurnal Pembayaran</h2><p class="form-help">Area akuntansi untuk meninjau sumber, error posting, dan pemrosesan ulang. Perubahan pemetaan tidak memproses pembayaran lama secara otomatis. Status pembayaran dan tiket tetap terpisah dari status jurnal.</p>
</section>
@forelse($payments as $payment)
    <div id="payment-accounting-{{ $payment->id }}"><p><a class="text-link" href="{{ route('admin.reservations.show', $payment->reservation) }}">Reservasi {{ $payment->reservation->code }}</a></p><x-payment-accounting :payment="$payment"/></div>
@empty
    <section class="panel empty-state"><p>Belum ada pembayaran berbayar untuk ditinjau.</p></section>
@endforelse
<x-pagination :paginator="$payments"/>
<x-confirmation-dialog/>
@endsection
