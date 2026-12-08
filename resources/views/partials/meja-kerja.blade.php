{{--
  Kepala dasbor ("meja kerja") untuk ketiga peran.
  Parameter:
    $mejaJudul   kalimat utama: apa yang perlu dikerjakan sekarang
    $mejaKet     satu kalimat keterangan (opsional)
    $mejaAksi    daftar tombol [label, url, utama?] (opsional)
    $mejaPeran   'notaris' | 'staf' | 'klien' — menandai langkah milik peran ini
  Rel langkah di bawahnya adalah urutan kerja kantor yang sebenarnya.
--}}
@php
  $jamMeja = (int) now('Asia/Jakarta')->format('G');
  $sapaMeja = $jamMeja < 11 ? 'Selamat pagi' : ($jamMeja < 15 ? 'Selamat siang' : ($jamMeja < 19 ? 'Selamat sore' : 'Selamat malam'));
  $kantorMeja = ($mejaPeran ?? 'klien') !== 'klien';
  $langkahMeja = [
    ['Jadwal konsultasi', 'Klien mengajukan, staf mengonfirmasi', ['staf', 'klien'], $kantorMeja ? 'booking.index' : 'klien.booking.index'],
    ['Kelengkapan dokumen', 'Klien menyiapkan, staf memeriksa', ['staf', 'klien'], 'persiapan.index'],
    ['Berkas pengurusan', 'Staf mencatat dan mengurus berkas', ['staf'], $kantorMeja ? 'berkas.index' : 'klien.berkas.index'],
    ['Pemeriksaan', 'Notaris/PPAT menyetujui atau meminta perbaikan', ['notaris'], $kantorMeja ? (($mejaPeran ?? '') === 'notaris' ? 'dashboard' : 'berkas.index') : null],
    ['Selesai', 'Dokumen diserahkan kepada klien', ['staf'], $kantorMeja ? 'berkas.index' : 'klien.berkas.index'],
  ];
@endphp
<header class="meja">
  <span class="meja-roset" data-guilloche="roset" aria-hidden="true"></span>
  <div class="meja-isi">
    <p class="meja-sapa">{{ $sapaMeja }}, {{ auth()->user()->name }}</p>
    <h1>{{ $mejaJudul }}</h1>
    @if(!empty($mejaKet))<p class="meja-ket">{{ $mejaKet }}</p>@endif
    @if(!empty($mejaAksi))
      <div class="meja-aksi">
        @foreach($mejaAksi as $aksi)
          <a class="btn {{ ($aksi[2] ?? false) ? 'btn-emas' : 'btn-kaca' }}" href="{{ $aksi[1] }}">{{ $aksi[0] }}</a>
        @endforeach
      </div>
    @endif
  </div>

  <p class="meja-jam" aria-hidden="true">
    <strong data-jam>{{ now('Asia/Jakarta')->format('H.i') }}</strong>
    <span>WIB · {{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F') }}</span>
  </p>

  <ol class="meja-alur" aria-label="Urutan kerja kantor">
    @foreach($langkahMeja as [$namaLangkah, $ketLangkah, $pemilik, $ruteLangkah])
      @php $milikSaya = in_array($mejaPeran ?? 'klien', $pemilik, true); @endphp
      <li @class(['is-saya' => $milikSaya])>
        @if($ruteLangkah)<a href="{{ route($ruteLangkah) }}">@else<span>@endif
          <b>{{ $loop->iteration }}</b>
          <strong>{{ $namaLangkah }}</strong>
          <small>{{ $ketLangkah }}</small>
        @if($ruteLangkah)</a>@else</span>@endif
      </li>
    @endforeach
  </ol>
</header>
