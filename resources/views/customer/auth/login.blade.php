<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Pelanggan — Grand Senyum Hotel Yogyakarta</title>
    <link rel="icon" href="{{ asset('images/brand/logo-grand-senyum.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body class="login-body">
<main class="login-layout">
    <div class="login-visual">
        <img src="{{ asset('images/events/ballroom.jpg') }}" alt="Ballroom Grand Senyum" width="1800" height="1100">
        <div class="login-visual-shade"></div>
        <div>
            <p class="eyebrow">Grand Senyum Hotel Yogyakarta</p>
            <h1>Pengalaman acara<br>tanpa batas,<br>dalam genggaman.</h1>
            <p>Kelola reservasi tiket acara, cetak e-ticket, dan pantau pengajuan banquet Anda dengan mudah.</p>
        </div>
        <span>YOGYAKARTA · INDONESIA</span>
    </div>
    <div class="login-form-side">
        <a href="{{ route('home') }}" class="login-back"><x-icon name="arrow" size="17"/> Kembali ke Beranda</a>
        <div class="login-form-wrap">
            <img class="login-logo" src="{{ asset('images/brand/logo-grand-senyum.png') }}" alt="Grand Senyum Hotel" width="185" height="95">
            <p class="eyebrow">Portal Pelanggan</p>
            <h2>Selamat Datang</h2>
            <p class="muted">Masuk untuk mengakses tiket dan riwayat reservasi Anda.</p>

            @if(session('status'))
                <div class="notice success-message" role="status" style="margin-block: 16px; padding: 12px 16px; border-radius: 8px; background: #edf7ed; color: #286139; display: flex; align-items: center; gap: 8px;">
                    <x-icon name="check"/>
                    <p style="margin: 0;">{{ session('status') }}</p>
                </div>
            @endif

            @if($errors->any())
                <div class="login-error" role="alert" style="margin-block: 16px; padding: 12px 16px; border-radius: 8px; background: #fff0ed; color: #a23f30; display: flex; align-items: flex-start; gap: 10px;">
                    <x-icon name="info"/>
                    <div>
                        <strong>Belum berhasil masuk</strong>
                        <p style="margin: 0; font-size: 13px;">{{ $errors->first() }}</p>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="login-form" style="margin-top: 20px;">
                @csrf
                <div class="form-field" style="margin-bottom: 16px;">
                    <label for="email" style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 13px;">Alamat Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="username" required autofocus maxlength="255" style="width: 100%; padding: 10px 14px; border: 1px solid var(--line); border-radius: 8px; font-size: 14px;" @error('email') aria-invalid="true" @enderror>
                </div>
                <div class="form-field" style="margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <label for="password" style="font-weight: 600; font-size: 13px; margin: 0;">Kata Sandi</label>
                        <a href="{{ route('reservations.recovery.create') }}" class="muted" style="font-size: 12px; text-decoration: underline;">Lupa tiket / kode?</a>
                    </div>
                    <div class="password-input">
                        <input id="password" type="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required maxlength="1024" style="width: 100%; padding: 10px 14px; border: 1px solid var(--line); border-radius: 8px; font-size: 14px;" @error('password') aria-invalid="true" @enderror>
                    </div>
                </div>
                <button class="button full-width" type="submit" style="width: 100%; justify-content: center;">
                    Masuk ke Dashboard Saya <x-icon name="arrow" size="18"/>
                </button>
            </form>

            <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid var(--line); text-align: center; font-size: 13.5px;">
                <p class="muted">Belum memiliki akun? <a href="{{ route('register') }}" style="color: var(--dark-gold); font-weight: 600;">Daftar Akun Baru</a></p>
                <div style="margin-top: 14px;">
                    <a href="{{ route('admin.login') }}" style="display: inline-flex; align-items: center; gap: 6px; color: var(--muted); font-size: 12.5px;">
                        <x-icon name="lock" size="14"/> Masuk sebagai Staf Admin
                    </a>
                </div>
            </div>
        </div>
        <p class="login-copyright">© {{ now()->year }} Grand Senyum Hotel Yogyakarta</p>
    </div>
</main>
</body>
</html>
