@extends('layouts.customer')
@section('title', __('Social Event'))
@section('content')
<section class="hero">
    <video class="hero-image" autoplay muted loop playsinline poster="{{ asset('images/events/ballroom.jpg') }}">
        <source src="{{ asset('videos/vidio fix.mp4') }}" type="video/mp4">
    </video>
    <div class="hero-shade"></div>
    <div class="container hero-content">
        <span class="badge hero-badge"><x-icon name="spark" size="17"/> {{ __('Pengalaman Social Event Pilihan') }}</span>
        <h1>{!! __('Momen istimewa,<br>sentuhan <em>Yogyakarta.</em>') !!}</h1>
        <p>{{ __('Social Event di Grand Senyum Hotel Yogyakarta') }}</p>
        <p class="hero-description">{{ __('Dari perjamuan berkelas hingga pengalaman budaya yang hangat. Temukan acara pilihan dan ciptakan kenangan bersama.') }}</p>
        <div class="hero-buttons"><a class="button" href="{{ route('events.index') }}">{{ __('Jelajahi Acara') }} <x-icon name="arrow"/></a><a class="button ghost" href="#pengalaman">{{ __('Temukan Pengalaman') }}</a></div>
    </div>
    <div class="hero-bottom"><span>GRAND SENYUM HOTEL YOGYAKARTA</span><span>{{ __('Budaya. Kebersamaan. Kenangan.') }}</span></div>
</section>
<section class="container journey" aria-label="{{ __('Cara menikmati acara') }}">
    <div><span class="icon-tile"><x-icon name="calendar" size="25"/></span><div><h2>{{ __('Temukan Acara') }}</h2><p>{{ __('Pilih pengalaman dengan jadwal, lokasi, dan harga yang jelas.') }}</p></div><span class="step-number">01</span></div>
    <div><span class="icon-tile"><x-icon name="ticket" size="25"/></span><div><h2>{{ __('Rencanakan Kehadiran') }}</h2><p>{{ __('Lihat detail acara dan ketersediaan tiket pilihan Anda.') }}</p></div><span class="step-number">02</span></div>
    <div><span class="icon-tile"><x-icon name="spark" size="25"/></span><div><h2>{{ __('Pantau Reservasi') }}</h2><p>{{ __('Simpan kode dan email pembeli untuk memantau status reservasi.') }}</p></div><span class="step-number">03</span></div>
</section>
<section id="pengalaman" class="container section featured">
    <div class="section-heading"><div><p class="eyebrow">{{ __('Pengalaman pilihan') }}</p><h2>{{ __('Acara yang patut dinantikan') }}</h2><p>{{ __('Rayakan rasa, kreativitas, dan kebersamaan bersama kami.') }}</p></div><a class="text-link" href="{{ route('events.index') }}">{{ __('Lihat Semua Acara') }} <x-icon name="arrow"/></a></div>
    @if($events->isEmpty())<div class="panel empty-state"><span class="icon-tile"><x-icon name="calendar"/></span><h2>{{ __('Belum ada acara yang bisa dipesan bulan ini.') }}</h2><p>{{ __('Silakan kembali untuk melihat jadwal bulan ini yang masih menerima reservasi.') }}</p></div>@else<div class="event-grid home-event-grid">@foreach($events as $event)<x-event-card :event="$event"/>@endforeach</div>@endif
</section>
<section class="container section" style="padding-top:10px;">
    <div class="panel" style="background:linear-gradient(105deg, #241e17 0%, #3a3024 100%);color:#f7edd8;padding:45px 48px;border-radius:20px;display:grid;grid-template-columns:1.5fr 1fr;gap:35px;align-items:center;box-shadow:0 8px 24px rgba(40,35,29,.12);">
        <div>
            <span class="badge" style="background:rgba(240,213,150,.15);color:#f0d596;border-color:rgba(240,213,150,.3);font-size:11px;margin-bottom:14px;"><x-icon name="spark" size="14"/> {{ __('Layanan Eksklusif Hotel') }}</span>
            <h2 style="font:400 32px/1.3 var(--serif);color:#fff;margin-bottom:12px;">{{ __('Rencanakan Wedding, Ulang Tahun & Meeting Anda') }}</h2>
            <p style="font-size:14px;color:#d8cbb5;line-height:1.8;max-width:540px;margin-bottom:24px;">{{ __('Rayakan momen berharga dengan fasilitas bintang empat Grand Senyum Hotel Yogyakarta. Tersedia simulator estimasi biaya acara interaktif untuk kemudahan rencana Anda.') }}</p>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                <a href="{{ route('packages.index') }}" class="button" style="background:var(--dark-gold);color:#fff;">{{ __('Jelajahi Paket & Simulator') }} <x-icon name="arrow" size="16"/></a>
                <a href="{{ route('packages.index') }}#simulator-section" class="button ghost" style="color:#f0d596;border-color:rgba(240,213,150,.4);">{{ __('Hitung Estimasi Biaya') }}</a>
            </div>
        </div>
        <div style="border-radius:14px;overflow:hidden;height:240px;box-shadow:0 4px 16px rgba(0,0,0,.3);">
            <img src="{{ asset('images/events/intimate-wedding.jpg') }}" alt="Grand Senyum Banquet" style="width:100%;height:100%;object-fit:cover;">
        </div>
    </div>
</section>
<section id="bantuan" class="container help-section section">
    <div><p class="eyebrow">{{ __('Bantuan acara') }}</p><h2>{!! __('Sebelum merencanakan<br>momen Anda.') !!}</h2><p>{{ __('Informasi singkat untuk mengenal social event Grand Senyum.') }}</p><span class="badge demo"><x-icon name="info" size="16"/> {{ __('Informasi Acara') }}</span></div>
    <div class="faq">
        <details><summary>{{ __('Bagaimana cara melihat jadwal dan harga?') }}</summary><p>{{ __('Buka Jelajahi Acara lalu pilih Lihat Detail. Jadwal, lokasi, harga per tiket, dan kuota tersedia pada setiap halaman acara. Semua waktu ditampilkan dalam WIB.') }}</p></details>
        <details><summary>{{ __('Apakah saya sudah bisa melakukan reservasi?') }}</summary><p>{{ __('Ya. Pilih jadwal yang menerima pendaftaran, isi kontak pembeli dan nama setiap pemegang tiket, lalu periksa ringkasan dan konfirmasikan. Pembayaran melalui Midtrans Sandbox.') }}</p></details>
        <details><summary>{{ __('Apakah bantuan chatbot sudah tersedia?') }}</summary><p>{{ __('Ya. Buka Bantuan Acara untuk bertanya tentang jadwal, lokasi, harga, kuota, status pendaftaran, dan cara reservasi. Pertanyaan pesanan atau pembayaran diarahkan ke Cek Reservasi. Untuk kebutuhan lain, hubungi petugas hotel secara langsung.') }}</p><a class="text-link" href="#bantuan" data-event-help-open aria-controls="event-help-panel" aria-expanded="false">{{ __('Buka Bantuan Acara') }}</a></details>
    </div>
</section>
@endsection
