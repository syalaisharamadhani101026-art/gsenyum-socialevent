@props(['event'])
<span {{ $attributes->class(['badge', 'full' => $event['status'] === 'closed' || $event['available'] === 0, 'warning' => $event['status'] === 'published' && $event['available'] > 0 && $event['available'] <= 5, 'success' => $event['status'] === 'published' && $event['available'] > 5]) }}>
    <x-icon :name="$event['status'] === 'closed' ? 'lock' : 'calendar'" size="16"/>
    @if($event['status'] === 'closed') {{ __('Pendaftaran Ditutup') }}
    @elseif($event['available'] === 0) {{ __('Kuota Tidak Tersedia') }}
    @elseif($event['available'] <= 5) {{ __('Kuota terbatas · :count tiket', ['count' => $event['available']]) }}
    @else {{ __('Tayang · :count tiket tersedia', ['count' => $event['available']]) }}
    @endif
</span>
