@extends('layouts.app')
@section('title', 'Profil saya')
@section('content')
@php $u = auth()->user(); @endphp

<header class="app-head">
  <div>
    <p class="kicker">Akun saya</p>
    <h1>Profil saya</h1>
    <p class="app-head-lead">Pastikan nomor WhatsApp dan email aktif untuk koordinasi berkas dan jadwal konsultasi.</p>
  </div>
</header>

@include('partials.studio-errors')

<div class="form-layout">
  <form class="kb-panel" method="POST" action="{{ route('profil.update') }}" data-nx-save>
    @csrf @method('PUT')

    <div class="field">
      <label for="username-profil">Username</label>
      <input id="username-profil" type="text" value="{{ $u->username }}" disabled aria-describedby="username-hint">
      <p class="field-hint" id="username-hint">Username tetap dan dipakai untuk masuk.</p>
    </div>

    <div class="field">
      <label for="name">Nama lengkap <span class="field-hint" style="display:inline">(sesuai KTP)</span></label>
      <input id="name" type="text" name="name" value="{{ old('name', $u->name) }}" required autocomplete="name" @error('name') aria-invalid="true" @enderror>
      @error('name')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="form-row">
      <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $u->email) }}" required autocomplete="email" @error('email') aria-invalid="true" @enderror>
        @error('email')<p class="field-error">{{ $message }}</p>@enderror
      </div>
      <div class="field">
        <label for="no_telp">Telepon / WhatsApp</label>
        <input id="no_telp" type="tel" name="no_telp" value="{{ old('no_telp', $u->no_telp) }}" placeholder="Contoh: 0812…" autocomplete="tel" @error('no_telp') aria-invalid="true" @enderror>
        @error('no_telp')<p class="field-error">{{ $message }}</p>@enderror
      </div>
    </div>

    <div class="field">
      <label for="alamat">Alamat</label>
      <textarea id="alamat" name="alamat" rows="3" autocomplete="street-address" @error('alamat') aria-invalid="true" @enderror>{{ old('alamat', $u->alamat) }}</textarea>
      @error('alamat')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="form-actions">
      <button class="btn">Simpan profil</button>
      <a class="text-link" href="{{ route('password.ubah') }}">Ubah kata sandi</a>
    </div>
  </form>

  <aside class="side-help" aria-label="Ringkasan akun">
    <p class="kicker">Akun</p>
    <dl class="data-list" style="margin:0">
      <div><dt>Peran</dt><dd>{{ $u->label_peran }}</dd></div>
      <div><dt>Username</dt><dd>{{ $u->username }}</dd></div>
    </dl>
  </aside>
</div>
@endsection
