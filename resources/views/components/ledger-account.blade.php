@props(['account', 'lines', 'opening', 'closing', 'totals', 'pageOpening', 'filters', 'preview' => false, 'totalCount' => 0, 'detailUrl' => null])
<section class="ledger-account-section" data-account-id="{{ $account->id }}">
<section class="ledger-account-heading"><h3>{{ $account->code }} — {{ $account->name }}</h3><p>{{ $account->groupLabel() }}{{ $account->is_active ? '' : ' · Akun nonaktif dengan riwayat jurnal' }}</p>@if($detailUrl)<a class="text-link ledger-detail-link" href="{{ $detailUrl }}">Lihat mutasi lengkap</a>@endif</section>
<dl class="ledger-period-balances"><div><dt>Saldo Awal Periode</dt><dd id="{{ $preview ? 'ledger-opening-'.$account->id : 'ledger-opening' }}"><x-report-balance :amount="$opening" :compact="true"/></dd></div><div><dt>Saldo Akhir Periode</dt><dd id="{{ $preview ? 'ledger-closing-'.$account->id : 'ledger-closing' }}"><x-report-balance :amount="$closing" :compact="true"/></dd></div></dl>
@if(!$preview || $totalCount > 0)
<section class="panel management-table"><div class="table-scroll" role="region" aria-label="Tabel Buku Besar" tabindex="0"><table class="event-table ledger-report-table">
<thead><tr><th class="col-date" scope="col">Tanggal</th><th class="col-journal" scope="col">No. Jurnal</th><th scope="col">Keterangan</th><th class="col-debit" scope="col">Debit</th><th class="col-kredit" scope="col">Kredit</th><th class="col-saldo" scope="col">Saldo (D/K)</th></tr></thead>
<tbody>
<tr class="report-opening-row"><th colspan="5" scope="row">{{ !$preview && $lines->currentPage() > 1 ? 'Saldo dibawa dari halaman sebelumnya' : 'Saldo awal periode' }}</th><td class="col-saldo"><x-report-balance :amount="$pageOpening" :compact="true"/></td></tr>
@forelse($lines as $line)
<tr><td class="col-date">{{ $line->journal->entry_date->format('d/m/Y') }}</td>
<td><a class="text-link report-reference" href="{{ route('admin.journals.show', ['journal' => $line->journal_entry_id, ...$filters, 'report' => 'ledger']) }}">{{ $line->journal->reference }}</a></td>
<td><span class="ledger-desc">{{ $line->journal->description }}</span><small>{{ $line->account_code }} — {{ $line->account_name }} · {{ $line->journal->schedule?->title ?? 'Saldo awal fixture demo' }}</small>
@if($line->journal->kind === 'expense')<small><a class="text-link" href="{{ route('admin.expenses.show', ['expense' => $line->journal->event_expense_id, ...$filters]) }}#expense-journal">Lihat realisasi sumber</a></small>@endif</td>
<td class="col-debit">{{ $line->debit ? 'Rp '.number_format($line->debit, 0, ',', '.') : '—' }}</td><td class="col-kredit">{{ $line->credit ? 'Rp '.number_format($line->credit, 0, ',', '.') : '—' }}</td><td class="col-saldo"><x-report-balance :amount="$line->running_balance" :compact="true"/></td></tr>
@empty<tr><td colspan="6" class="report-empty"><strong>Tidak ada mutasi pada periode ini</strong><p>Saldo awal dan saldo akhir tetap memperhitungkan riwayat yang sesuai dengan filter.</p></td></tr>@endforelse
</tbody>
<tfoot><tr><th colspan="3" scope="row">Total mutasi periode · seluruh hasil filter</th><td class="col-debit">Rp {{ number_format($totals['debit'], 0, ',', '.') }}</td><td class="col-kredit">Rp {{ number_format($totals['credit'], 0, ',', '.') }}</td><td class="col-saldo">—</td></tr><tr><th colspan="5" scope="row">Saldo akhir periode</th><td class="col-saldo"><x-report-balance :amount="$closing" :compact="true"/></td></tr></tfoot>
</table></div></section>
@else<p class="ledger-no-movements">Tidak ada mutasi; saldo awal dibawa sebagai saldo akhir periode.</p>@endif
@if($preview && $totalCount > $lines->count())<p class="report-caption ledger-preview-note">Menampilkan {{ $lines->count() }} dari {{ number_format($totalCount, 0, ',', '.') }} mutasi. Total mutasi dan saldo akhir di atas mencakup seluruh periode akun ini. <a class="text-link" href="{{ $detailUrl }}">Lihat mutasi lengkap</a></p>@endif
@if(!$preview)<x-pagination :paginator="$lines"/>@endif
</section>
