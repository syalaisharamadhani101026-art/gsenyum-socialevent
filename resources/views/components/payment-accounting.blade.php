@props(['payment'])
<section class="panel form-section">
    <h3>{{ $payment->order_id }}</h3>
    <p class="form-help">Lingkungan: {{ $payment->environment === 'production' ? 'Operasional' : ($payment->environment === 'sandbox' ? 'Sandbox' : 'Transaksi lama / belum diklasifikasikan') }} · Pembayaran: {{ $payment->statusLabel() }} · Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
    <dl class="reservation-facts"><div><dt>Tanggal pembayaran efektif (WIB)</dt><dd>{{ $payment->effective_paid_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') ?? 'Belum tersedia dari provider' }}</dd></div>
    @foreach(['advance' => 'Jurnal uang muka', 'revenue' => 'Jurnal pendapatan'] as $stage => $label)<div><dt>{{ $label }}</dt><dd><strong>{{ $payment->accountingLabel($stage) }}</strong>@if($problem = $payment->accountingProblemLabel($stage))<br>{{ $problem }}@endif</dd></div>@endforeach</dl>
    @foreach($payment->journals as $journal)<p><a class="text-link" href="{{ route('admin.journals.show', $journal) }}">{{ $journal->reference }} · {{ $journal->kindLabel() }} · {{ $journal->entry_date->format('d/m/Y') }}</a></p>@endforeach
    @if($payment->environment === 'production' && $payment->paid_at && (in_array($payment->advance_status, ['pending', 'review', 'failed'], true) || in_array($payment->revenue_status, ['pending', 'review', 'failed'], true)))
    <form method="POST" action="{{ route('admin.payments.post-journal', $payment) }}" data-confirm-title="Proses ulang jurnal?" data-confirm-message="Sumber pembayaran diperiksa ulang. Jurnal yang sudah diposting tidak digandakan.">@csrf<input type="hidden" name="confirm" value="1"><button class="button outline" type="submit">Proses Ulang Jurnal</button><noscript><label><input type="checkbox" required> Saya menyetujui pemrosesan ulang jurnal.</label></noscript></form>
    @endif
</section>
