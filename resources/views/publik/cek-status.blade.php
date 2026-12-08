@extends('layouts.publik')
@section('title','Penelusuran berkas')
@section('content')

@include('partials.page-head', [
  'judul' => 'Penelusuran berkas',
  'ket' => 'Gunakan nomor dan tahun yang tercantum pada tanda terima kantor. Nomor lama dengan awalan NTR- juga dapat digunakan.',
  'kicker' => 'Tanpa masuk akun',
  'induk' => 'Cek berkas',
])

<section class="section">
  <div class="wrap split">

    <form class="slip slip-solo" data-reveal method="POST" action="{{ route('cek-status.periksa') }}">
      @csrf
      <div class="slip-title">
        <strong>Tanda terima berkas</strong>
        <span class="reg">No. ····· / {{ now('Asia/Jakarta')->year }}</span>
      </div>
      <div class="slip-row">
        <div class="field">
          <label for="nomor">Nomor berkas</label>
          <input id="nomor" name="nomor" value="{{ old('nomor') }}" maxlength="24" placeholder="00012"
                 autocomplete="off" required autofocus
                 @error('nomor') aria-invalid="true" aria-describedby="nomor-error" @enderror>
        </div>
        <span class="slip-sep" aria-hidden="true">/</span>
        <div class="field">
          <label for="tahun">Tahun</label>
          <input id="tahun" name="tahun" value="{{ old('tahun', now('Asia/Jakarta')->year) }}" inputmode="numeric"
                 pattern="[0-9]{4}" maxlength="4" required
                 @error('tahun') aria-invalid="true" aria-describedby="tahun-error" @enderror>
        </div>
      </div>
      @error('nomor')<p class="field-error" id="nomor-error" role="alert">{{ $message }}</p>@enderror
      @error('tahun')<p class="field-error" id="tahun-error" role="alert">{{ $message }}</p>@enderror
      <button class="btn btn-full">Telusuri berkas</button>
      <p class="field-hint" style="text-align:center">
        Tidak menemukan nomor berkas?
        <a href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">Hubungi kantor</a>
      </p>
    </form>

    <div data-reveal>
      {{-- Peraga tahap berkas: gambar yang sama dengan langkah keempat alur di beranda --}}
      <div class="mg-solo" data-mg-solo>@include('partials.alur-gerak', ['adegan' => 4])</div>

      <h2>Yang ditampilkan pada hasil penelusuran</h2>
      <ul class="privacy-list ya">
        @foreach(['Jenis layanan', 'Tahap pengurusan saat ini dan posisi berkas', 'Perkiraan selesai, bila sudah ditetapkan kantor', 'Riwayat tahapan yang dibagikan kantor'] as $item)
          <li>@include('partials.ui-icon',['name'=>'check'])<span>{{ $item }}</span></li>
        @endforeach
      </ul>

      <h3 style="margin-top:var(--sp-5)">Yang tidak ditampilkan</h3>
      <ul class="privacy-list tidak">
        @foreach(['Nama dan kontak para pihak', 'Dokumen dan unggahan', 'Catatan internal kantor'] as $item)
          <li>@include('partials.ui-icon',['name'=>'x'])<span>{{ $item }}</span></li>
        @endforeach
      </ul>

      <a class="aside-link" style="margin-top:var(--sp-5)" href="{{ route('login') }}">
        <span><strong>Rincian dokumen ada di portal klien</strong><small>Masuk untuk melihat dan melengkapi dokumen berkas Anda.</small></span>
        @include('partials.ui-icon',['name'=>'arrow'])
      </a>
    </div>

  </div>
</section>
@endsection
