@props(['amount', 'compact' => false])
<span class="nowrap">Rp {{ number_format(abs($amount), 0, ',', '.') }} <span class="balance-side">@if($compact)<abbr title="{{ $amount > 0 ? 'Debit' : ($amount < 0 ? 'Kredit' : 'Nihil') }}">{{ $amount > 0 ? 'D' : ($amount < 0 ? 'K' : '—') }}</abbr>@else{{ $amount > 0 ? 'Debit' : ($amount < 0 ? 'Kredit' : 'Nihil') }}@endif</span></span>
