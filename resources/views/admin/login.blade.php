<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
    <title>Masuk Admin — Grand Senyum Hotel</title>
    <link rel="icon" href="{{ asset('images/brand/logo-grand-senyum.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body class="login-body">
<main class="login-layout">
    <div class="login-visual"><img src="{{ asset('images/events/ballroom.jpg') }}" alt="" width="1800" height="1100"><div class="login-visual-shade"></div><div><p class="eyebrow">Grand Senyum Hotel Yogyakarta</p><h1>Setiap acara,<br>sebuah cerita<br>istimewa.</h1><p>Ruang pengelolaan social event<br>dengan sentuhan keramahan Grand Senyum.</p></div><span>YOGYAKARTA · INDONESIA</span></div>
    <div class="login-form-side">
        <a href="{{ route('home') }}" class="login-back"><x-icon name="arrow" size="17"/> Kembali ke website</a>
        <div class="login-form-wrap">
            <img class="login-logo" src="{{ asset('images/brand/logo-grand-senyum.png') }}" alt="Grand Senyum Hotel" width="185" height="95">
            <p class="eyebrow">Social Event Admin</p><h2>Selamat datang kembali</h2><p class="muted">Masuk untuk mengelola momen istimewa para tamu.</p>
            @if(session('status'))<div class="notice success-message" role="status"><x-icon name="check"/><p>{{ session('status') }}</p></div>@endif
            @if($errors->any())<div class="login-error" role="alert"><x-icon name="info"/><div><strong>Belum berhasil masuk</strong><p>Periksa kembali email dan kata sandi Anda.</p></div></div>@endif
            <form method="POST" action="{{ route('admin.login.store') }}" class="login-form">
                @csrf
                <div class="form-field"><label for="email">Email admin</label><input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="admin@hotel.com" autocomplete="username" required autofocus maxlength="255" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>@error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror</div>
                <div class="form-field"><label for="password">Kata sandi</label><div class="password-input"><input id="password" type="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required maxlength="1024" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror><button type="button" class="password-toggle" data-password-toggle aria-controls="password" aria-pressed="false">Tampilkan</button></div>@error('password')<p class="field-error" id="password-error">{{ $message }}</p>@enderror</div>
                <button class="button full-width" type="submit">Masuk ke Dashboard <x-icon name="arrow" size="18"/></button>
            </form>
            <p class="login-restricted"><x-icon name="lock" size="16"/> Akses khusus admin Grand Senyum Hotel. <a href="{{ route('login') }}" style="display:block;margin-top:8px;color:var(--dark-gold);text-decoration:underline;">Bukan admin? Masuk Portal Pelanggan</a></p>
        </div>
        <p class="login-copyright">© {{ now()->year }} Grand Senyum Hotel Yogyakarta</p>
    </div>
</main>
</body>
</html>
