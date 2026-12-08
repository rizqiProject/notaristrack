@extends('layouts.publik')
@section('title','Keterangan umum')
@section('description','Keterangan umum mengenai persiapan kunjungan, pajak jual beli tanah, sertipikat elektronik, jenis perseroan terbatas, dan data yang diminta kantor notaris dan PPAT.')
@section('content')

@include('partials.page-head', [
  'judul' => 'Keterangan umum',
  'ket' => 'Penjelasan singkat tentang hal yang sering ditanyakan sebelum pengurusan dimulai. Persyaratan per layanan ada pada panduan.',
  'kicker' => 'Bacaan sebelum berkunjung',
  'induk' => 'Keterangan umum',
])

<section class="section">
  <div class="wrap">
    <ul class="record-list" data-reveal>
      @foreach([
        ['publik.informasi.kunjungan', 'Yang perlu dibawa saat datang', 'Persiapan kunjungan pertama: dokumen, siapa yang hadir, dan tanda terima.', 'Umum'],
        ['publik.informasi.pajak', 'Pajak dan biaya negara pada jual beli tanah', 'Siapa membayar PPh dan BPHTB, biaya negara lainnya, dan urutan yang lazim.', 'Pertanahan'],
        ['publik.informasi.sertipikat', 'Sertipikat elektronik', 'Apa itu sertipikat elektronik dan pengaruhnya pada pengurusan berkas.', 'Pertanahan'],
        ['publik.informasi.badan', 'Badan usaha dan badan hukum', 'Beda badan usaha dengan badan hukum, bentuk mana yang berbadan hukum, dan mana yang memakai akta notaris.', 'Badan usaha'],
        ['publik.informasi.pt', 'PT perorangan dan PT persekutuan modal', 'Perbedaan keduanya, dan jenis yang pendiriannya memakai akta notaris.', 'Badan usaha'],
        ['publik.informasi.data', 'Mengapa kantor meminta data Anda', 'Kewajiban notaris dan PPAT mengenali pengguna jasa, dan data yang diminta.', 'Umum'],
        ['publik.informasi.istilah', 'Daftar istilah', 'Arti singkat istilah seperti AJB, APHT, BPHTB, roya, dan waarmerking.', 'Umum'],
      ] as [$rute, $judul, $ket, $tanda])
        <li class="record">
          <div class="record-main">
            <h2><a href="{{ route($rute) }}">{{ $judul }}</a></h2>
            <p>{{ $ket }}</p>
          </div>
          <div class="record-side">
            <span class="record-tag">{{ $tanda }}</span>
            <a class="text-link" href="{{ route($rute) }}" aria-label="Baca: {{ $judul }}">Baca</a>
          </div>
        </li>
      @endforeach
    </ul>

    <p class="section-foot">
      Mencari daftar dokumen untuk satu layanan?
      <a class="text-link" href="{{ route('panduan.index') }}">Buka panduan persyaratan</a>
    </p>
  </div>
</section>

@endsection
