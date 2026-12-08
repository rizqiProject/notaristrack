@extends('layouts.publik')
@section('title','Lupa kata sandi')
@section('content')
@php
  $terkirim = session('email_dikirim');
  $menit = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');
  $tujuan = (string) session('email_tujuan');
  $pakaiGmail = str_ends_with(strtolower($tujuan), '@gmail.com');
@endphp

<section class="lp">
  @include('auth.partials.pita', [
    'judul' => $terkirim ? 'Periksa email Anda' : 'Lupa kata sandi?',
    'sub' => $terkirim ? 'Satu langkah lagi untuk masuk kembali.' : 'Kami kirimkan tautan untuk membuat kata sandi baru.',
  ])

  <div class="lp-kartu">
    @if($terkirim)
      <div class="la-berhasil" role="status">
        @include('auth.partials.langkah-pemulihan', ['aktif' => 2])
        <div class="la-amplop" aria-hidden="true">
          <span class="la-amplop-lingkar"></span>
          <svg class="la-surat" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6.5h18v11H3z"/><path d="m3.5 7 8.5 6.5L20.5 7"/></svg>
          <svg class="la-centang" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
        </div>
        <h2>Tautan sudah dikirim</h2>
        <p>Jika <span class="la-email-tujuan">{{ $terkirim }}</span> terdaftar, tautan untuk membuat kata sandi baru sudah masuk. Tautan berlaku {{ $menit }} menit.</p>
        <p>Tidak ada di kotak masuk? Periksa folder Spam atau Promosi.</p>
        <div class="la-aksi">
          @if($pakaiGmail)
            <a class="lp-tombol" href="https://mail.google.com/mail/u/0/#inbox" target="_blank" rel="noopener noreferrer"><span class="la-label">Buka Gmail</span></a>
          @endif
          <form method="POST" action="{{ route('password.email') }}" data-la-form>
            @csrf
            <input type="hidden" name="email" value="{{ $tujuan }}">
            <button class="lp-tombol lp-tombol-garis" type="submit" data-la-hitung="60" data-proses="Mengirim ulang…"><span class="la-putar" aria-hidden="true"></span><span class="la-label">Kirim ulang tautan</span><span class="la-hitung"></span></button>
          </form>
        </div>
        <p class="lp-bawah">Sudah ingat?<a class="lp-tautan" href="{{ route('login') }}">Kembali masuk</a></p>
      </div>
    @else
      <form method="POST" action="{{ route('password.email') }}" class="lp-tumpuk" data-la-form novalidate>
        @csrf
        @include('auth.partials.langkah-pemulihan', ['aktif' => 1])

        <div class="field">
          <label class="lp-label" for="email">Email akun</label>
          <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" inputmode="email" required autofocus
                 aria-describedby="email-help @error('email')email-error @enderror" @error('email') aria-invalid="true" @enderror>
          <p class="field-hint" id="email-help">Email yang Anda pakai saat membuat akun. Tautan berlaku {{ $menit }} menit.</p>
          @error('email')<p id="email-error" class="field-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <button class="lp-tombol" type="submit" data-proses="Mengirim tautan…"><span class="la-putar" aria-hidden="true"></span><span class="la-label">Kirim tautan</span></button>

        <div class="lp-pesan lp-pesan-info">
          @include('partials.ui-icon',['name'=>'info'])
          <span>Email tidak masuk atau sudah tidak aktif? <a href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">Hubungi kantor lewat WhatsApp</a>. Staf akan mencocokkan identitas Anda.</span>
        </div>

        <p class="lp-bawah">Sudah ingat?<a class="lp-tautan" href="{{ route('login') }}">Kembali masuk</a></p>
      </form>
    @endif
  </div>
</section>
@endsection
