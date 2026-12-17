@extends('layouts.customer')
@section('title', 'Reservasi Acara')
@section('content')
<section class="container section reservation-page">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('events.index') }}">Jelajahi Acara</a><span>/</span><a href="{{ route('events.show', $event['slug']) }}">Detail Acara</a><span>/</span><span>Reservasi</span></nav>
    <p class="eyebrow">Langkah 1 dari 2 · Data peserta</p><h1>Rencanakan kehadiran Anda</h1><p class="lead">Satu kontak pembeli, satu nama untuk setiap tiket. Tidak perlu membuat akun.</p>
    <x-reservation-errors :errors="$errors" :alerts="$alerts"/>
    @if($event['status'] !== 'published' || $event['available'] < 1)
        <div class="panel empty-state"><span class="icon-tile"><x-icon name="lock"/></span><h2>{{ $event['status'] === 'closed' ? 'Pendaftaran Ditutup' : 'Kuota sedang tidak tersedia' }}</h2><p>Acara ini belum dapat menerima reservasi baru. Silakan pilih jadwal lain atau periksa kembali nanti.</p><a class="button" href="{{ route('events.index') }}">Jelajahi Acara</a></div>
    @else
    <div class="reservation-layout">
        <div>
            <form method="GET" action="{{ route('reservations.create', $event['slug']) }}" class="panel form-section quantity-picker" data-ticket-picker data-available="{{ $event['available'] }}" data-max-tickets="{{ $maxTickets }}">
                <input type="hidden" name="form" value="{{ $token }}">
                <div class="form-field"><label for="ticket-quantity">Jumlah tiket</label><input type="number" name="quantity" id="ticket-quantity" value="{{ $quantity }}" min="0" step="1" inputmode="numeric" required aria-describedby="ticket-quantity-help"><p class="form-help" id="ticket-quantity-help">Masukkan jumlah tiket secara manual. Tersedia {{ $event['available'] }} tiket, maksimal {{ $maxTickets }} tiket per reservasi.</p></div>
                <button class="button outline" type="submit">Atur Jumlah Tiket</button>
            </form>
            <form method="POST" action="{{ route('reservations.preview', $event['slug']) }}" class="management-form" data-reservation-form>
                @csrf<input type="hidden" name="form_token" value="{{ $token }}"><input type="hidden" name="quantity" value="{{ $quantity }}" data-ticket-quantity>
                <section class="panel form-section"><h3>Kontak Pembeli</h3><div class="form-grid">
                    <x-form-field name="buyer_name" label="Nama lengkap pembeli" :value="$data['buyer_name'] ?? ''" maxlength="150" autocomplete="name" required/>
                    <x-form-field name="buyer_email" label="Email pembeli" type="email" :value="$data['buyer_email'] ?? ''" maxlength="255" autocomplete="email" required/>
                    <x-form-field name="buyer_whatsapp" label="Nomor WhatsApp" type="tel" :value="$data['buyer_whatsapp'] ?? ''" maxlength="25" autocomplete="tel" placeholder="Contoh: +6281234567890" required/>
                </div><p class="form-help">Simpan email ini untuk Cek Reservasi bersama kode pesanan Anda.</p></section>
                <section class="panel form-section"><h3>Preferensi & Permintaan Khusus (Opsional)</h3><p class="form-help">Sampaikan preferensi konsumsi atau kebutuhan khusus kepada tim hospitality hotel.</p>
                    <x-form-field name="special_requests" label="Preferensi / Kebutuhan Khusus" :value="$data['special_requests'] ?? ''" maxlength="255" placeholder="Contoh: Vegetarian / Bebas seafood / Bawa matras sendiri / Meja dekat panggung" :required="false"/>
                </section>
                <section class="panel form-section"><h3>Nama Pemegang Tiket</h3><p class="form-help">Isi satu nama untuk setiap tiket, termasuk nama pembeli jika ikut hadir.</p>
                    <p class="form-help" data-holder-empty @if($quantity > 0) hidden @endif>Isi jumlah tiket minimal 1 untuk menampilkan kolom nama pemegang.</p>
                    <div class="holder-fields" data-holder-fields>@for($index = 0; $index < $quantity; $index++)<x-form-field :name="'holders.'.$index" :label="'Pemegang tiket '.($index + 1)" :value="$data['holders'][$index] ?? ''" maxlength="150" required/>@endfor</div>
                    <template data-holder-template><x-form-field name="holders.__INDEX__" label="Pemegang tiket __NUMBER__" maxlength="150" :use-old="false" required/></template>
                </section>
                <div class="form-actions"><a class="button outline" href="{{ route('events.show', $event['slug']) }}">Kembali</a><button class="button" type="submit">Lihat Ringkasan <x-icon name="arrow" size="18"/></button></div>
            </form>
        </div>
        <aside class="panel form-section reservation-snapshot"><p class="eyebrow">Pilihan acara Anda</p><h2>{{ $event['title'] }}</h2><ul class="event-meta"><li><x-icon name="calendar"/>{{ \Carbon\CarbonImmutable::parse($event['date'])->locale('id')->translatedFormat('l, j F Y') }}</li><li><x-icon name="clock"/>{{ $event['time'] }}</li><li><x-icon name="pin"/>{{ $event['location'] }}</li></ul>
            <div class="estimate-total"><span>Harga per tiket</span><strong>Rp {{ number_format($event['price'], 0, ',', '.') }}</strong></div>
            <p class="form-help">{{ $event['available'] }} kursi tersedia. Kursi ditahan setelah konfirmasi, selama {{ config('reservations.hold_minutes') }} menit. Ketersediaan akan diperiksa kembali.</p>
        </aside>
    </div>
    <dialog id="ticket-quantity-notice" class="confirmation-dialog" aria-labelledby="ticket-quantity-notice-title" aria-describedby="ticket-quantity-notice-message" data-message="{{ $quantityNotice ?: $errors->first('quantity') }}">
        <span class="icon-tile"><x-icon name="info" size="26"/></span><h2 id="ticket-quantity-notice-title">Periksa jumlah tiket</h2><p id="ticket-quantity-notice-message"></p>
        <div class="form-actions"><button class="button" type="button" data-close-quantity-notice>Tutup</button></div>
    </dialog>
    @endif
</section>
@endsection
