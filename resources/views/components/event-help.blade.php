@props(['contextSlug' => ''])
<div id="event-help" data-endpoint="{{ route('event-help') }}" data-context-slug="{{ $contextSlug }}" data-catalog-url="{{ route('events.index') }}" data-request-timeout="{{ (config('event_help.timeout') + 5) * 1000 }}">
    <a class="event-help-launcher" href="{{ route('home') }}#bantuan" data-event-help-open aria-controls="event-help-panel" aria-expanded="false" title="{{ __('Buka Chatbot AI Concierge') }}">
        <span class="bot-launcher-icon"><x-icon name="spark" size="18"/></span>
        <span class="bot-launcher-text">{{ __('Chatbot AI') }}</span>
        <span class="bot-online-indicator" title="Online 24/7"></span>
    </a>
    <section id="event-help-panel" class="event-help-panel" role="dialog" aria-modal="false" aria-labelledby="event-help-title" hidden>
        <header class="event-help-header">
            <span class="event-help-icon"><x-icon name="spark" size="22"/></span>
            <div>
                <h2 id="event-help-title">{{ __('Senyum Bot — AI Concierge') }}</h2>
                <p><span class="bot-status-dot"></span> {{ __('Asisten Virtual Grand Senyum Hotel') }}</p>
            </div>
            <button class="event-help-close" type="button" data-event-help-close aria-label="{{ __('Tutup Chatbot') }}">×</button>
        </header>
        <div class="event-help-messages" data-chat-messages role="log" aria-live="polite" aria-relevant="additions" aria-label="{{ __('Percakapan Chatbot') }}">
            <div class="event-help-bubble assistant">
                <p>{{ __('Halo! Saya Senyum Bot, asisten virtual Grand Senyum Hotel Yogyakarta. 🏨✨

Saya siap membantu Anda seputar:
• Jadwal & lokasi agenda acara gaya hidup
• Harga tiket & ketersediaan kuota
• Cara reservasi instan tanpa akun
• Informasi paket banquet (Wedding, Birthday, & Meeting)

Silakan ketik pertanyaan Anda atau pilih pertanyaan cepat di bawah:') }}</p>
            </div>
        </div>
        <div class="event-help-quick" aria-label="{{ __('Pertanyaan cepat') }}">
            <button type="button" data-chat-question="{{ __('Jadwal') }}">📅 {{ __('Jadwal Acara') }}</button>
            <button type="button" data-chat-question="{{ __('Harga') }}">💰 {{ __('Harga Tiket') }}</button>
            <button type="button" data-chat-question="{{ __('Kuota') }}">🎟️ {{ __('Cek Kuota') }}</button>
            <button type="button" data-chat-question="{{ __('Cara Reservasi') }}">⚡ {{ __('Cara Reservasi') }}</button>
            <button type="button" data-chat-question="{{ __('Info paket banquet') }}">💐 {{ __('Paket Banquet') }}</button>
        </div>
        <form class="event-help-form" data-chat-form method="POST" action="{{ route('event-help') }}">
            @csrf
            <label class="sr-only" for="event-help-message">{{ __('Pertanyaan tentang acara') }}</label>
            <textarea id="event-help-message" name="message" rows="2" maxlength="{{ config('event_help.max_message') }}" placeholder="{{ __('Tulis pertanyaan ke Senyum Bot…') }}" required></textarea>
            <button class="button small" type="submit">{{ __('Kirim') }}</button>
        </form>
        <p class="event-help-footnote">
            {{ __('Butuh bantuan staf langsung?') }} <a href="https://wa.me/6282135477676" target="_blank" rel="noopener noreferrer" style="color:var(--dark-gold);font-weight:600">Chat WhatsApp CS (0821-3547-7676)</a>. {{ __('Layanan aktif 24 Jam.') }}
        </p>
    </section>
</div>
