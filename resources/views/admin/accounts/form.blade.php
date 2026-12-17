@extends('layouts.admin')
@section('title', $account->exists ? 'Edit Akun' : 'Tambah Akun')
@section('breadcrumb', 'Master Data / Daftar Akun')
@section('content')
<div class="management-heading"><div><h2>{{ $account->exists ? 'Edit Akun' : 'Tambah Akun' }}</h2><p>Atur identitas, kelompok, dan status akun.</p></div><a class="text-link" href="{{ route('admin.accounts.index') }}">Kembali ke daftar</a></div>
<form class="management-form" method="POST" action="{{ $account->exists ? route('admin.accounts.update', $account) : route('admin.accounts.store') }}">@csrf @if($account->exists) @method('PUT') @endif
    <section class="panel form-section"><div class="form-grid">
        <x-form-field name="code" label="Kode akun" :value="$account->code" :use-old="! $used" maxlength="30" :readonly="$used" required placeholder="Contoh: 5-101"/>
        <x-form-field name="name" label="Nama akun" :value="$account->name" maxlength="150" required/>
        <div class="form-field"><label for="group">Kelompok akun *</label>@if($used)<input type="hidden" name="group" value="{{ $account->group }}">@endif<select name="group" id="group" required @disabled($used)>@foreach(\App\Models\Account::GROUPS as $value=>$label)<option value="{{ $value }}" @selected(old('group', $account->group) === $value)>{{ $label }}</option>@endforeach</select>@error('group')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div class="form-field"><label for="is-active">Status akun *</label><select id="is-active" name="is_active" required><option value="1" @selected(old('is_active', $account->exists ? (int) $account->is_active : 1) == 1)>Aktif</option><option value="0" @selected(old('is_active', $account->exists ? (int) $account->is_active : 1) == 0)>Nonaktif</option></select></div>
    </div>@if($used)<p class="form-help">Akun sudah dipakai. Kode dan kelompok dipertahankan; nama dan status aktif masih dapat diperbarui. Identitas akun pada jurnal yang sudah diposting tidak berubah.</p>@endif</section>
    <div class="form-actions"><a class="button outline" href="{{ route('admin.accounts.index') }}">Batal</a><button class="button" type="submit">Simpan Akun</button></div>
</form>
@endsection
