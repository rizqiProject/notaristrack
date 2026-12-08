@extends('layouts.publik')
@section('title','Masuk ke akun')
@section('content')
@php($aksesKantor = request('akses') === 'kantor' || old('akses') === 'kantor')

<section class="lp">
  @include('auth.partials.pita', [
    'judul' => $aksesKantor ? 'Masuk ke ruang kerja' : 'Masuk ke akun Anda',
    'sub' => $aksesKantor ? 'Untuk staf dan Notaris/PPAT kantor.' : 'Gunakan username atau email dan kata sandi Anda.',
  ])

  <div class="lp-kartu">
    <form method="POST" action="{{ route('login') }}" class="lp-tumpuk" data-la-form>
      @csrf
      <input type="hidden" name="akses" value="{{ $aksesKantor ? 'kantor' : 'klien' }}">

      @unless($aksesKantor)
        <a class="lp-tombol lp-tombol-garis" href="{{ route('cek-status') }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><circle cx="11" cy="14" r="2.5"/><path d="m13 16 2 2"/></svg>
          Cek berkas tanpa akun
        </a>
        <p class="lp-atau">Atau masuk dengan akun</p>
      @endunless

      @if(session('status'))
        <div class="lp-pesan lp-pesan-ok" role="status">@include('partials.ui-icon',['name'=>'check'])<span>{{ session('status') }}</span></div>
      @endif

      <div class="field">
        <label class="sr-only" for="login">Username atau email</label>
        <input id="login" name="login" value="{{ old('login') }}" placeholder="Username atau email" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus
               @error('login') aria-invalid="true" aria-describedby="login-error" @enderror>
        @error('login')<p class="field-error" id="login-error" role="alert">{{ $message }}</p>@enderror
      </div>

      <div class="field">
        <label class="sr-only" for="password">Kata sandi</label>
        @include('auth.partials.sandi', ['id' => 'password', 'nama' => 'password', 'placeholder' => 'Kata sandi', 'autocomplete' => 'current-password'])
      </div>

      <div class="lp-baris">
        <label class="lp-centang"><input type="checkbox" name="ingat" value="1"> Ingat saya</label>
        <a class="lp-tautan" href="{{ route('password.request') }}">Lupa kata sandi?</a>
      </div>

      <button class="lp-tombol" type="submit" data-proses="Memeriksa…"><span class="la-putar" aria-hidden="true"></span><span class="la-label">Masuk</span></button>

      @unless($aksesKantor)
        <p class="lp-bawah">Belum punya akun?<a class="lp-tautan" href="{{ route('register') }}">Daftar</a></p>
      @else
        <p class="lp-bawah">Akun staf dibuat oleh Notaris/PPAT melalui menu Pengguna.</p>
      @endunless
    </form>
  </div>
</section>
@endsection
