@extends('layouts.app')
@section('title', isset($user) ? 'Ubah pengguna' : 'Tambah pengguna')
@section('content')
@php $diriSendiri = isset($user) && $user->id === auth()->id(); @endphp

<a class="back-link" href="{{ route('kantor.pengguna.index') }}">@include('partials.ui-icon',['name'=>'back'])Pengguna &amp; akses</a>

<header class="app-head">
  <div>
    <p class="kicker">Pengguna &amp; akses</p>
    <h1>{{ isset($user) ? 'Ubah pengguna' : 'Tambah pengguna' }}</h1>
    @isset($user)<p class="app-head-lead">{{ $user->name }} · {{ $user->label_peran }}</p>@endisset
  </div>
</header>

@include('partials.studio-errors')

<div class="form-layout">
  <form class="kb-panel" method="POST" action="{{ isset($user) ? route('kantor.pengguna.update', $user) : route('kantor.pengguna.store') }}" data-nx-save>
    @csrf
    @isset($user) @method('PUT') @endisset

    <div class="form-section">
      <h2>Identitas</h2>
      <div class="field">
        <label for="name">Nama lengkap</label>
        <input id="name" type="text" name="name" value="{{ old('name', $user?->name) }}" autocomplete="off" @error('name') aria-invalid="true" @enderror>
        @error('name')<p class="field-error">{{ $message }}</p>@enderror
      </div>
      <div class="form-row">
        <div class="field">
          <label for="email">Email</label>
          <input id="email" type="email" name="email" value="{{ old('email', $user?->email) }}" autocomplete="off" aria-describedby="email-hint" @error('email') aria-invalid="true" @enderror>
          <p class="field-hint" id="email-hint">Diperlukan agar pengguna dapat memulihkan kata sandinya sendiri.</p>
          @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
          <label for="no_telp">Telepon / WhatsApp</label>
          <input id="no_telp" type="tel" name="no_telp" value="{{ old('no_telp', $user?->no_telp) }}" autocomplete="off" @error('no_telp') aria-invalid="true" @enderror>
          @error('no_telp')<p class="field-error">{{ $message }}</p>@enderror
        </div>
      </div>
      <div class="field">
        <label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" rows="2" @error('alamat') aria-invalid="true" @enderror>{{ old('alamat', $user?->alamat) }}</textarea>
        @error('alamat')<p class="field-error">{{ $message }}</p>@enderror
      </div>
    </div>

    <div class="form-section">
      <h2>Akses portal</h2>
      <div class="form-row">
        <div class="field">
          <label for="role">Peran</label>
          <select id="role" name="role" @disabled($diriSendiri) @if($diriSendiri) aria-describedby="role-hint" @endif @error('role') aria-invalid="true" @enderror>
            @foreach (['notaris' => 'Notaris/PPAT', 'staf' => 'Staf', 'klien' => 'Klien'] as $nilai => $label)
              <option value="{{ $nilai }}" @selected(old('role', $user?->role ?? 'klien') === $nilai)>{{ $label }}</option>
            @endforeach
          </select>
          @if ($diriSendiri)<p class="field-hint" id="role-hint">Peran akun Anda sendiri tidak bisa diubah.</p>@endif
          @error('role')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
          <label for="username">Username</label>
          <input id="username" type="text" name="username" value="{{ old('username', $user?->username) }}" autocomplete="off" autocapitalize="none" spellcheck="false" @error('username') aria-invalid="true" @enderror>
          @error('username')<p class="field-error">{{ $message }}</p>@enderror
        </div>
      </div>
      <div class="field">
        <label for="password">Kata sandi</label>
        <input id="password" type="password" name="password" autocomplete="new-password" aria-describedby="password-hint" @error('password') aria-invalid="true" @enderror>
        <p class="field-hint" id="password-hint">{{ isset($user) ? 'Kosongkan bila tidak diubah. Isi untuk mengganti kata sandi pengguna yang lupa, lalu sampaikan secara langsung.' : 'Paling sedikit 8 karakter.' }}</p>
        @error('password')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      @unless($diriSendiri)
        <input type="hidden" name="login_aktif" value="0">
        <label class="check-block">
          <input type="checkbox" name="login_aktif" value="1" @checked(old('login_aktif', $user?->login_aktif ?? true))>
          <span>Aktifkan akses akun<small>Pastikan identitas dan kewenangan sebelum memberi akses. Untuk klien baru, sampaikan username dan kata sandi secara langsung.</small></span>
        </label>
      @endunless
    </div>

    <div class="form-actions">
      <button class="btn">Simpan</button>
      <a class="text-link" href="{{ route('kantor.pengguna.index') }}">Batal</a>
    </div>
  </form>

  <aside class="side-help" aria-label="Petunjuk peran">
    <p class="kicker">Peran</p>
    <h2>Apa yang dapat dibuka setiap peran</h2>
    <ul>
      <li><strong>Notaris/PPAT</strong> — seluruh berkas, pemeriksaan, dan pengelolaan kantor.</li>
      <li><strong>Staf</strong> — berkas, persiapan dokumen, jadwal konsultasi, laporan, dan artikel.</li>
      <li><strong>Klien</strong> — hanya pengurusan miliknya sendiri.</li>
    </ul>
  </aside>
</div>
@endsection
