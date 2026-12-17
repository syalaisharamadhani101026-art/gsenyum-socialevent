@extends('layouts.admin')
@section('title', $item['label'])
@section('breadcrumb', $group)
@section('content')
<div class="panel planned-module">
    <span class="icon-tile large"><x-icon :name="$item['icon']" size="34"/></span>
    <span class="badge demo">Rencana · Tahap Berikutnya</span>
    <h2>{{ $item['label'] }}</h2>
    <p>{{ $item['description'] }}</p>
    <div class="notice"><x-icon name="info"/><p>Modul ini dikembangkan pada tahap berikutnya. Saat ini Anda dapat mengelola acara dan jadwal serta memantau reservasi customer.</p></div>
    <div class="planned-links"><a class="button" href="{{ route('admin.dashboard') }}">Kembali ke Dashboard</a><a class="button outline" href="{{ route('events.index') }}">Lihat Katalog Customer <x-icon name="arrow" size="18"/></a></div>
</div>
@endsection
