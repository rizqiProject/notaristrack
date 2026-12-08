@extends('layouts.app')
@section('title','Pemeriksaan Berkas')
@section('content')

{{--
  Ruang kerja Notaris/PPAT.
  Kiri: antrean bahan yang diajukan staf. Kanan: bahan terpilih dan keputusan.
--}}

@php
  $tunggu = (int) $stats['menunggu'];
@endphp
@include('partials.meja-kerja', [
  'mejaPeran' => 'notaris',
  'mejaJudul' => $tunggu > 0 ? $tunggu.' berkas menunggu keputusan Anda' : 'Tidak ada berkas yang menunggu keputusan',
  'mejaKet' => $tunggu > 0 ? 'Pilih berkas di antrean, lihat dokumennya, lalu setujui atau minta perbaikan.' : 'Berkas baru muncul di sini setelah staf mengajukannya.',
  'mejaAksi' => $tunggu > 0
    ? [['Periksa sekarang', route('pemeriksaan.index',['pemeriksaan'=>'menunggu']).'#bahan-terpilih', true], ['Semua berkas', route('berkas.index')]]
    : [['Semua berkas', route('berkas.index')]],
])

<nav class="stat-strip" style="--n:3" aria-label="Saring menurut hasil pemeriksaan">
  @foreach([
    ['menunggu', 'Menunggu keputusan', $stats['menunggu'], 'tunggu', 'clock'],
    ['perlu_perbaikan', 'Diminta perbaikan', $stats['perlu_perbaikan'], null, 'alert'],
    ['disetujui', 'Sudah disetujui', $stats['disetujui'], 'selesai', 'check-circle'],
  ] as [$kunci, $label, $angka, $nada, $ikon])
    <a class="stat" href="{{ route('pemeriksaan.index',['pemeriksaan'=>$kunci]) }}"
       @if($filter === $kunci) aria-current="true" @endif
       @if($nada && $angka > 0) data-tone="{{ $nada }}" @endif>
      <i aria-hidden="true">@include('partials.ui-icon',['name'=>$ikon])</i>
      <span>{{ $label }}</span>
      <strong data-count>{{ $angka }}</strong>
    </a>
  @endforeach
</nav>

<div class="review-layout">

  <div class="dash-col">
    <section class="panel-box" aria-labelledby="judul-antrean">
      <header class="box-head">
        <h2 id="judul-antrean">Antrean pemeriksaan</h2>
        <span class="reg">{{ $items->total() }} berkas</span>
      </header>

      <form class="queue-search" method="GET" action="{{ route('pemeriksaan.index') }}" role="search">
        <input type="hidden" name="pemeriksaan" value="{{ $filter }}">
        <label class="sr-only" for="q">Nama klien atau nomor berkas</label>
        <input id="q" name="q" type="search" value="{{ $q }}" maxlength="120" placeholder="Nama klien atau nomor berkas">
        <button class="btn btn-soft">Cari</button>
      </form>

      @if($items->isNotEmpty())
        <ul class="queue">
          @foreach($items as $b)
            <li>
              <a href="{{ route('pemeriksaan.index',['q'=>$q,'pemeriksaan'=>$filter,'page'=>$items->currentPage(),'berkas'=>$b->id]) }}#bahan-terpilih"
                 @if($selected?->id === $b->id) aria-current="true" @endif>
                <span class="reg">{{ $b->nomorTampil() }}</span>
                <span class="status-chip" data-tone="{{ $b->status_pemeriksaan === 'menunggu' ? 'tunggu' : ($b->pemeriksaanBerlaku() ? 'selesai' : 'netral') }}">{{ $b->labelPemeriksaan() }}</span>
                <strong>{{ $b->layanan?->nama }}</strong>
                <small>{{ $b->klien?->name ?? 'Klien tidak tersedia' }}</small>
              </a>
            </li>
          @endforeach
        </ul>
      @else
        <p class="empty-line">Tidak ada berkas pada daftar ini.</p>
      @endif

      @include('partials.pager',['items'=>$items])
      @if($filter !== 'belum_diajukan')
        <p class="queue-lain"><a class="nx-text-link" href="{{ route('pemeriksaan.index',['pemeriksaan'=>'belum_diajukan']) }}">Lihat berkas yang belum diajukan</a></p>
      @endif
    </section>

    @php
      $bagian = [
        ['Menunggu keputusan', (int) $stats['menunggu'], 'tunggu'],
        ['Diminta perbaikan', (int) $stats['perlu_perbaikan'], 'biru'],
        ['Sudah disetujui', (int) $stats['disetujui'], 'selesai'],
      ];
      $jumlahBagian = array_sum(array_column($bagian, 1));
      $geserDonat = 0;
    @endphp
    @if($jumlahBagian > 0)
    <section class="panel-box" aria-labelledby="judul-komposisi">
      <header class="box-head"><h2 id="judul-komposisi">Komposisi pemeriksaan</h2></header>
      <div class="donat">
        <svg viewBox="0 0 120 120" role="img" aria-label="Diagram: {{ collect($bagian)->map(fn ($b) => $b[1].' '.mb_strtolower($b[0]))->implode(', ') }}">
          <circle class="donat-dasar" cx="60" cy="60" r="46" pathLength="100"/>
          @foreach($bagian as [$namaBagian, $nilaiBagian, $nadaBagian])
            @php $persen = round($nilaiBagian / $jumlahBagian * 100, 2); @endphp
            @if($nilaiBagian > 0)
              <circle class="donat-iris" data-tone="{{ $nadaBagian }}" cx="60" cy="60" r="46" pathLength="100"
                      style="--p:{{ $persen }};--o:{{ $geserDonat }};--u:{{ $loop->index }}"/>
            @endif
            @php $geserDonat += $persen; @endphp
          @endforeach
          <text x="60" y="58" text-anchor="middle" class="donat-angka">{{ $jumlahBagian }}</text>
          <text x="60" y="74" text-anchor="middle" class="donat-ket">berkas</text>
        </svg>
        <ul>
          @foreach($bagian as [$namaBagian, $nilaiBagian, $nadaBagian])
            <li data-tone="{{ $nadaBagian }}">
              <span>{{ $namaBagian }}</span>
              <strong>{{ $nilaiBagian }}</strong>
              <small>{{ round($nilaiBagian / $jumlahBagian * 100) }}%</small>
            </li>
          @endforeach
        </ul>
      </div>
    </section>
    @endif

    @if($jadwal->isNotEmpty())
    <section class="panel-box" aria-labelledby="judul-jadwal">
      <header class="box-head">
        <h2 id="judul-jadwal">Konsultasi mendatang</h2>
        <a class="nx-text-link" style="margin-left:auto" href="{{ route('booking.index') }}">Kelola jadwal</a>
      </header>
        <ul class="agenda">
          @foreach($jadwal as $j)
            <li>
              <time>{{ $j->tanggal->locale('id')->translatedFormat('j M') }}<strong>{{ substr($j->jam, 0, 5) }}</strong></time>
              <div><strong>{{ $j->user?->name }}</strong><small>{{ $j->layanan?->nama }}</small></div>
            </li>
          @endforeach
        </ul>
    </section>
    @endif
  </div>

  <div id="bahan-terpilih">
    @if($selected)
      <article class="panel-box">
        <header class="review-head">
          <div>
            <span class="reg">No. {{ $selected->nomorTampil() }}</span>
            <h2>{{ $selected->layanan?->nama }}</h2>
            <p>Klien: {{ $selected->klien?->name }} · Versi bahan {{ $selected->versi_bahan }}</p>
          </div>
          <a class="btn btn-soft btn-sm" href="{{ route('berkas.show',$selected) }}#dokumen">Buka berkas lengkap</a>
        </header>

        <h3 class="review-sub">Dokumen pengurusan</h3>
        @if($selected->dokumen->isNotEmpty())
          <ul class="doc-rows">
            @foreach($selected->dokumen as $d)
              <li>
                <a href="{{ route('berkas.show',$selected) }}#dokumen">
                  @include('partials.ui-icon',['name'=>'document'])
                  <span>{{ $d->nama_asli }}</span>
                  <small>{{ $d->labelPemeriksaan() }}</small>
                </a>
              </li>
            @endforeach
          </ul>
        @else
          <p class="empty-line" style="margin-bottom:var(--sp-5)">Belum ada dokumen yang diunggah pada berkas ini.</p>
        @endif

        @include('partials.pemeriksaan-berkas',['berkas'=>$selected])
      </article>
    @else
      <div class="panel-box">
        <p class="empty-line">
          Pilih berkas di antrean untuk melihat dokumen dan mencatat keputusan.
          <br><a class="nx-text-link" style="margin-top:var(--sp-3)" href="{{ route('berkas.index') }}">Lihat semua berkas</a>
        </p>
      </div>
    @endif
  </div>

</div>
@endsection
