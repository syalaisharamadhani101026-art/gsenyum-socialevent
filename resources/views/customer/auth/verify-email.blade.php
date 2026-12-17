<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Email Anda — Grand Senyum Hotel Yogyakarta</title>
    <link rel="icon" href="{{ asset('images/brand/logo-grand-senyum.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-body">
<main class="login-layout">
    <div class="login-visual">
        <img src="{{ asset('images/events/ballroom.jpg') }}" alt="Ballroom Grand Senyum" width="1800" height="1100">
        <div class="login-visual-shade"></div>
        <div>
            <p class="eyebrow">Grand Senyum Hotel Yogyakarta</p>
            <h1>Selangkah lagi menuju<br>riwayat acara Anda.</h1>
            <p>Verifikasi alamat email untuk menghubungkan reservasi dan pengajuan paket yang menggunakan alamat tersebut.</p>
        </div>
        <span>YOGYAKARTA · INDONESIA</span>
    </div>
    <div class="login-form-side">
        <a href="{{ route('home') }}" class="login-back"><x-icon name="arrow" size="17"/> Kembali ke Beranda</a>
        <div class="login-form-wrap">
            <img class="login-logo" src="{{ asset('images/brand/logo-grand-senyum.png') }}" alt="Grand Senyum Hotel" width="185" height="95">
            <p class="eyebrow">Akun Pelanggan</p>
            <h2>Verifikasi Email Anda</h2>
            <p class="muted">Kami mengirim tautan verifikasi ke email akun Anda. Buka tautan tersebut untuk melihat riwayat reservasi dan pengajuan paket. Pembelian sebagai tamu tetap tersedia tanpa akun.</p>

            @if($problem || session('verification_error'))
                <div class="login-error" role="alert" style="margin-block: 18px; padding: 14px 16px; border-radius: 8px; background: #fff0ed; color: #a23f30;">
                    {{ $problem ?? session('verification_error') }}
                </div>
            @elseif(session('verification_status'))
                <div role="status" style="margin-block: 18px; padding: 14px 16px; border-radius: 8px; background: #f6f0e4; color: #6f4d10;">
                    {{ session('verification_status') }}
                </div>
            @endif

            <p class="muted" style="margin-block: 18px;">Tautan berlaku 60 menit. Jika email belum tiba, periksa folder Spam atau gunakan tombol kirim ulang.</p>

            @auth
                @unless(auth()->user()->hasVerifiedEmail())
                    <form method="POST" action="{{ route('verification.send') }}" style="margin-bottom: 12px;">
                        @csrf
                        <button class="button full-width" type="submit" style="width: 100%; justify-content: center;">Kirim Ulang Email Verifikasi</button>
                    </form>
                @else
                    <a href="{{ route('customer.dashboard') }}" class="button full-width" style="width: 100%; justify-content: center;">Buka Dashboard</a>
                @endunless
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="button outline full-width" type="submit" style="width: 100%; justify-content: center;">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="button full-width" style="width: 100%; justify-content: center;">Masuk ke Akun Saya</a>
            @endauth
        </div>
        <p class="login-copyright">© {{ now()->year }} Grand Senyum Hotel Yogyakarta</p>
    </div>
</main>
</body>
</html>
