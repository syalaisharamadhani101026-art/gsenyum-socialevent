@extends('layouts.customer')
@section('title', 'Akses Terbatas')
@section('content')
<section class="container section empty-state"><p class="eyebrow">403 · Akses terbatas</p><h1>Halaman khusus admin hotel.</h1><p>Akun Anda tidak memiliki akses ke halaman internal.</p><a class="button" href="{{ route('home') }}">Kembali ke Beranda</a>@auth<form class="error-logout" method="POST" action="{{ route('admin.logout') }}">@csrf<button class="button outline">Keluar dari Akun</button></form>@endauth</section>
@endsection
