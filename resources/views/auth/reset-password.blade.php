@extends('layouts.publik')
@section('title','Buat kata sandi baru')
@section('content')

<section class="lp">
  @include('auth.partials.pita', [
    'judul' => 'Buat kata sandi baru',
    'sub' => 'Langkah terakhir. Setelah disimpan, masuk kembali dengan kata sandi baru.',
  ])

  <div class="lp-kartu">
    <form method="POST" action="{{ route('password.update') }}" class="lp-tumpuk" data-la-form>
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">
      @include('auth.partials.langkah-pemulihan', ['aktif' => 3])

      <div class="field">
        <label class="lp-label" for="email">Email akun</label>
        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" readonly required
               @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
        @error('email')<p id="email-error" class="field-error" role="alert">{{ $message }}</p>@enderror
      </div>

      <div class="field">
        <label class="lp-label" for="password">Kata sandi baru</label>
        @include('auth.partials.sandi', ['id' => 'password', 'nama' => 'password', 'placeholder' => 'Sedikitnya 8 karakter', 'autocomplete' => 'new-password', 'minimal' => 8, 'kekuatan' => 'kekuatan-sandi', 'fokus' => true])
      </div>

      <div class="field">
        <label class="lp-label" for="password_confirmation">Ulangi kata sandi baru</label>
        @include('auth.partials.sandi', ['id' => 'password_confirmation', 'nama' => 'password_confirmation', 'placeholder' => 'Ketik ulang kata sandi', 'autocomplete' => 'new-password', 'minimal' => 8])
      </div>

      <button class="lp-tombol" type="submit" data-proses="Menyimpan…"><span class="la-putar" aria-hidden="true"></span><span class="la-label">Simpan kata sandi</span></button>

      <div class="lp-pesan lp-pesan-info">
        @include('partials.ui-icon',['name'=>'info'])
        <span>Demi keamanan, akun ini otomatis keluar dari perangkat lain setelah kata sandi diganti.</span>
      </div>

      <p class="lp-bawah">Tautan kedaluwarsa?<a class="lp-tautan" href="{{ route('password.request') }}">Minta tautan baru</a></p>
    </form>
  </div>
</section>
@endsection
