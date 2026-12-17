@extends('layouts.customer')
@section('title', 'Halaman Tidak Ditemukan')
@section('content')
<section class="container section empty-state"><p class="eyebrow">404 · Halaman tidak ditemukan</p><h1>Mari temukan momen lainnya.</h1><p>Halaman atau acara yang Anda cari tidak tersedia.</p><a class="button" href="{{ route('events.index') }}">Jelajahi Acara <x-icon name="arrow"/></a></section>
@endsection
