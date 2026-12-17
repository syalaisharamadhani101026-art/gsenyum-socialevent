@props(['event'])
<article class="event-card">
    <a class="event-image" href="{{ route('events.show', $event['slug']) }}" tabindex="-1" aria-hidden="true">
        <img src="{{ asset($event['image']) }}" alt="" loading="lazy" width="640" height="400">
        <x-event-availability :event="$event" class="availability"/>
        <span class="image-caption">{{ __('Foto ilustrasi') }}</span>
    </a>
    <div class="event-body">
        <p class="eyebrow">{{ __($event['category']) }}</p>
        <h3><a href="{{ route('events.show', $event['slug']) }}">{{ $event['title'] }}</a></h3>
        <ul class="event-meta">
            <li><x-icon name="calendar"/><span>{{ \Carbon\CarbonImmutable::parse($event['date'])->locale(app()->getLocale())->translatedFormat('l, j F Y') }}</span></li>
            <li><x-icon name="clock"/><span>{{ $event['time'] }}</span></li>
            <li><x-icon name="pin"/><span>{{ $event['location'] }}</span></li>
        </ul>
        <div class="event-card-bottom"><p><strong>Rp{{ number_format($event['price'], 0, ',', '.') }}</strong><span> {{ __('/ tiket') }}</span></p><a href="{{ route('events.show', $event['slug']) }}" class="text-link" aria-label="{{ __('Lihat detail') }} {{ $event['title'] }}">{{ __('Lihat Detail') }} <x-icon name="arrow" size="18"/></a></div>
    </div>
</article>
