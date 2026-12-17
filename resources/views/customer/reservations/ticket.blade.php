@extends('layouts.customer')
@section('title', 'Detail Tiket')
@section('content')
@php
    $calStart = $ticket->reservation->schedule->date->format('Ymd').'T'.str_replace(':', '', substr($ticket->reservation->schedule->start_time, 0, 5)).'00';
    $calEnd = $ticket->reservation->schedule->date->format('Ymd').'T'.str_replace(':', '', substr($ticket->reservation->schedule->end_time, 0, 5)).'00';
    $calUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE&text='.urlencode($ticket->reservation->schedule->title).'&dates='.$calStart.'/'.$calEnd.'&details='.urlencode('Tiket Grand Senyum: '.$ticket->code).'&location='.urlencode('Grand Senyum Hotel Yogyakarta, '.$ticket->reservation->schedule->location);
    $waShareUrl = 'https://wa.me/?text='.urlencode('Halo! Saya sudah pegang tiket '.$ticket->reservation->schedule->title.' di Grand Senyum Hotel Yogyakarta untuk tanggal '.$ticket->reservation->schedule->date->locale('id')->translatedFormat('l, j F Y').'. Info acara: '.route('events.show', $ticket->reservation->schedule->slug));
@endphp
<section class="container section reservation-page narrow-reservation">
    <p class="eyebrow">Tiket Anda</p><h1>Detail Tiket</h1>
    <p class="lead">Tunjukkan kode tiket ini kepada petugas hotel saat hadir di venue acara.</p>
    <section class="panel form-section order-details">
        <div class="form-section-heading">
            <div>
                <p class="eyebrow">Kode Tiket</p>
                <h2 class="reservation-code"><x-copy-code :code="$ticket->code" label="Salin kode tiket"/></h2>
            </div>
            <div>
                @if($ticket->isCheckedIn())
                    <span class="badge success" style="font-size:11px;"><x-icon name="check" size="14"/> Hadir ({{ $ticket->checked_in_at->format('H:i') }} WIB)</span>
                @else
                    <span class="badge" style="font-size:11px;">Belum Hadir</span>
                @endif
                <x-reservation-status :reservation="$ticket->reservation"/>
            </div>
        </div>
        <h3>{{ $ticket->reservation->schedule->title }}</h3>
        <dl class="reservation-facts">
            <div><dt>Nama pemegang tiket</dt><dd><strong>{{ $ticket->holder_name }}</strong></dd></div>
            <div><dt>Jadwal</dt><dd>{{ $ticket->reservation->schedule->date->locale('id')->translatedFormat('l, j F Y') }}<br>{{ substr($ticket->reservation->schedule->start_time, 0, 5) }} - {{ substr($ticket->reservation->schedule->end_time, 0, 5) }} WIB</dd></div>
            <div><dt>Lokasi</dt><dd>{{ $ticket->reservation->schedule->location }}</dd></div>
            @if($ticket->reservation->special_requests)
                <div><dt>Preferensi / Catatan</dt><dd>{{ $ticket->reservation->special_requests }}</dd></div>
            @endif
        </dl>
        
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin:18px 0 14px;">
            <a class="button small outline" href="{{ $calUrl }}" target="_blank" rel="noopener noreferrer" title="Tambahkan ke Google Calendar"><x-icon name="calendar" size="14"/> Simpan ke Google Calendar</a>
            <a class="button small outline" href="{{ $waShareUrl }}" target="_blank" rel="noopener noreferrer" style="color:#25d366;border-color:#b5ebc7;" title="Bagikan ke WhatsApp"><x-icon name="whatsapp" size="14"/> Ajak Teman via WhatsApp</a>
        </div>

        <div class="notice"><x-icon name="lock"/><p>Detail pembeli, tiket lain, dan PDF seluruh pesanan hanya tersedia melalui akses reservasi lengkap dengan kode reservasi dan email pembeli.</p></div>
    </section>
    <div class="form-actions"><a class="button outline" href="{{ route('reservations.lookup') }}">Cek Reservasi Lain</a><a class="button" href="{{ route('events.index') }}">Jelajahi Acara</a></div>
</section>
@endsection
