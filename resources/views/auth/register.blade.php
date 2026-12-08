@extends('layouts.publik')
@section('title','Buat akun klien')
@section('content')

<section class="lp">
  @include('auth.partials.pita', [
    'judul' => 'Buat akun klien',
    'sub' => 'Sudah punya akun? <a href="'.e(route('login')).'">Masuk</a>',
  ])

  <div class="lp-kartu lp-kartu-lebar">
    <form method="POST" action="{{ route('register') }}" class="lp-tumpuk" data-la-form>
      @csrf

      <div class="lp-pesan lp-pesan-info">
        @include('partials.ui-icon',['name'=>'info'])
        <span>Akun dipakai untuk memantau berkas atas nama Anda. Membuat akun tidak otomatis memulai pengurusan.</span>
      </div>

      <div class="field">
        <label class="lp-label" for="name">Nama lengkap sesuai KTP</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Contoh: Budi Santoso" autocomplete="name" required
               aria-describedby="name-help @error('name')name-error @enderror" @error('name') aria-invalid="true" @enderror>
        <p class="field-hint" id="name-help">Dipakai kantor untuk mencocokkan berkas atas nama Anda.</p>
        @error('name')<p class="field-error" id="name-error" role="alert">{{ $message }}</p>@enderror
      </div>

      <div class="lp-dua">
        <div class="field">
          <label class="lp-label" for="username">Username</label>
          <input id="username" name="username" type="text" value="{{ old('username') }}" placeholder="budi_santoso" autocomplete="username" minlength="4" maxlength="30" autocapitalize="none" spellcheck="false" required
                 aria-describedby="username-help @error('username')username-error @enderror" @error('username') aria-invalid="true" @enderror>
          <p class="field-hint" id="username-help">4–30 huruf, angka, - atau _.</p>
          @error('username')<p class="field-error" id="username-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="field">
          <label class="lp-label" for="no_telp">WhatsApp <span style="font-weight:500;color:var(--la-abu)">(opsional)</span></label>
          <input id="no_telp" name="no_telp" type="tel" value="{{ old('no_telp') }}" placeholder="08xx xxxx xxxx" autocomplete="tel" inputmode="tel"
                 aria-describedby="no_telp-help @error('no_telp')no_telp-error @enderror" @error('no_telp') aria-invalid="true" @enderror>
          <p class="field-hint" id="no_telp-help">Bila ada dokumen yang kurang.</p>
          @error('no_telp')<p class="field-error" id="no_telp-error" role="alert">{{ $message }}</p>@enderror
        </div>
      </div>

      <div class="field">
        <label class="lp-label" for="email">Alamat email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" inputmode="email" required
               aria-describedby="email-help @error('email')email-error @enderror" @error('email') aria-invalid="true" @enderror>
        <p class="field-hint" id="email-help">Tautan dikirim ke email ini bila Anda lupa kata sandi.</p>
        @error('email')<p class="field-error" id="email-error" role="alert">{{ $message }}</p>@enderror
      </div>

      <div class="field">
        <label class="lp-label" for="password">Kata sandi</label>
        @include('auth.partials.sandi', ['id' => 'password', 'nama' => 'password', 'placeholder' => 'Sedikitnya 8 karakter', 'autocomplete' => 'new-password', 'minimal' => 8, 'kekuatan' => 'kekuatan-sandi'])
      </div>

      <div class="field">
        <label class="lp-label" for="password_confirmation">Ulangi kata sandi</label>
        @include('auth.partials.sandi', ['id' => 'password_confirmation', 'nama' => 'password_confirmation', 'placeholder' => 'Ketik ulang kata sandi', 'autocomplete' => 'new-password'])
      </div>

      <button class="lp-tombol" type="submit" data-proses="Membuat akun…"><span class="la-putar" aria-hidden="true"></span><span class="la-label">Buat akun</span></button>

      <p class="lp-bawah">Dengan membuat akun, Anda telah membaca <a class="lp-tautan" href="{{ route('publik.privasi') }}">penggunaan data dan akses berkas</a>.</p>
    </form>
  </div>
</section>
@endsection
