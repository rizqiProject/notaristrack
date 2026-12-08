@extends('layouts.app')
@section('title', 'Kata sandi')
@section('content')

<header class="app-head">
  <div>
    <p class="kicker">Akun saya</p>
    <h1>Ubah kata sandi</h1>
  </div>
</header>

@include('partials.studio-errors')

<div class="form-layout">
  <form class="kb-panel" method="POST" action="{{ route('password.perbarui') }}">
    @csrf @method('PUT')

    <div class="field">
      <label for="password_lama">Kata sandi saat ini</label>
      <input id="password_lama" type="password" name="password_lama" autocomplete="current-password" required @error('password_lama') aria-invalid="true" @enderror>
      @error('password_lama')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
      <label for="password">Kata sandi baru</label>
      <input id="password" type="password" name="password" autocomplete="new-password" required aria-describedby="password-hint" @error('password') aria-invalid="true" @enderror>
      <p class="field-hint" id="password-hint">Paling sedikit 8 karakter.</p>
      @error('password')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
      <label for="password_confirmation">Ulangi kata sandi baru</label>
      <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
    </div>

    <div class="form-actions">
      <button class="btn">Simpan kata sandi</button>
      <a class="text-link" href="{{ route('profil') }}">Kembali ke profil</a>
    </div>
  </form>

  <aside class="side-help" aria-label="Saran">
    <p class="kicker">Saran</p>
    <ul>
      <li>Gunakan kata sandi yang tidak dipakai di layanan lain.</li>
      <li>Jangan menyampaikan kata sandi kepada siapa pun, termasuk staf kantor.</li>
    </ul>
  </aside>
</div>
@endsection
