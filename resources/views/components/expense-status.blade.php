@props(['expense'])
<span @class(['badge', 'open' => $expense->status === 'posted', 'warning' => $expense->status !== 'posted'])>{{ $expense->statusLabel() }}</span>
