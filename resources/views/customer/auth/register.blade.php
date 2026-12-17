<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun Pelanggan — Grand Senyum Hotel Yogyakarta</title>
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
            <h1>Bergabung bersama<br>keluarga besar<br>Grand Senyum.</h1>
            <p>Dapatkan kemudahan pemesanan tiket acara, pemantauan reservasi, dan penawaran banquet eksklusif.</p>
        </div>
        <span>YOGYAKARTA · INDONESIA</span>
    </div>
    <div class="login-form-side">
        <a href="{{ route('home') }}" class="login-back"><x-icon name="arrow" size="17"/> Kembali ke Beranda</a>
        <div class="login-form-wrap">
            <img class="login-logo" src="{{ asset('images/brand/logo-grand-senyum.png') }}" alt="Grand Senyum Hotel" width="185" height="95">
            <p class="eyebrow">Registrasi Akun</p>
            <h2>Daftar Akun Pelanggan</h2>
            <p class="muted">Gunakan email yang sama dengan pemesanan tiket Anda. Riwayat reservasi akan terhubung setelah alamat email akun diverifikasi.</p>

            @if($errors->any())
                <div class="login-error" role="alert" style="margin-block: 16px; padding: 12px 16px; border-radius: 8px; background: #fff0ed; color: #a23f30; display: flex; align-items: flex-start; gap: 10px;">
                    <x-icon name="info"/>
                    <div>
                        <strong>Pendaftaran belum berhasil</strong>
                        <p style="margin: 0; font-size: 13px;">{{ $errors->first() }}</p>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="login-form" style="margin-top: 20px;">
                @csrf
                <div class="form-field" style="margin-bottom: 14px;">
                    <label for="name" style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 13px;">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Contoh: Budi Santoso" required autofocus maxlength="100" style="width: 100%; padding: 10px 14px; border: 1px solid var(--line); border-radius: 8px; font-size: 14px;" @error('name') aria-invalid="true" @enderror>
                </div>
                <div class="form-field" style="margin-bottom: 14px;">
                    <label for="email" style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 13px;">Alamat Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="budi@example.com" autocomplete="username" required maxlength="255" style="width: 100%; padding: 10px 14px; border: 1px solid var(--line); border-radius: 8px; font-size: 14px;" @error('email') aria-invalid="true" @enderror>
                </div>
                <div class="form-field" style="margin-bottom: 14px;">
                    <label for="password" style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 13px;">Kata Sandi (Min. 6 Karakter)</label>
                    <input id="password" type="password" name="password" placeholder="Buat kata sandi aman" autocomplete="new-password" required maxlength="1024" style="width: 100%; padding: 10px 14px; border: 1px solid var(--line); border-radius: 8px; font-size: 14px;" @error('password') aria-invalid="true" @enderror>
                </div>
                <div class="form-field" style="margin-bottom: 20px;">
                    <label for="password_confirmation" style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 13px;">Konfirmasi Kata Sandi</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Ulangi kata sandi" autocomplete="new-password" required maxlength="1024" style="width: 100%; padding: 10px 14px; border: 1px solid var(--line); border-radius: 8px; font-size: 14px;">
                </div>
                <button class="button full-width" type="submit" style="width: 100%; justify-content: center;">
                    Daftar Sekarang <x-icon name="arrow" size="18"/>
                </button>
            </form>

            <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid var(--line); text-align: center; font-size: 13.5px;">
                <p class="muted">Sudah memiliki akun? <a href="{{ route('login') }}" style="color: var(--dark-gold); font-weight: 600;">Masuk di Sini</a></p>
            </div>
        </div>
        <p class="login-copyright">© {{ now()->year }} Grand Senyum Hotel Yogyakarta</p>
    </div>
</main>
</body>
</html>
