@extends('layouts.publik')
@section('title','Jenis layanan')
@section('description','Daftar jenis layanan notaris dan PPAT beserta persyaratan dokumen pada Kantor Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn.')
@section('content')

@php
  use Illuminate\Support\Str;
  use App\Support\MenuLayanan;

  $judulHalaman = $bidang === 'notaris'
      ? 'Layanan notaris'
      : ($bidang === 'ppat' ? 'Layanan PPAT' : 'Jenis layanan');

  $ketHalaman = match ($bidang) {
      'notaris' => 'Akta dan layanan kenotariatan yang ditangani kantor. Pilih layanan untuk melihat persyaratan dokumennya.',
      'ppat' => 'Pembuatan akta tanah dan pengurusan pertanahan yang ditangani kantor. Pilih layanan untuk melihat persyaratan dokumennya.',
      default => 'Pengurusan yang ditangani kantor. Pilih layanan untuk melihat persyaratan dokumennya.',
  };

  // Kelompokkan agar Notaris dan PPAT terpisah jelas.
  $kelompok = $layanans->groupBy(fn ($l) => $l->bidang?->value ?? 'lain');
  $urutan = [
      'notaris' => 'Layanan Notaris',
      'ppat' => 'Layanan PPAT',
      'notaris_ppat' => 'Layanan Notaris / PPAT',
      'lain' => 'Layanan lainnya',
  ];
@endphp

@include('partials.page-head', [
  'judul' => $judulHalaman,
  'ket' => $ketHalaman,
  'kicker' => 'Daftar layanan',
  'induk' => 'Layanan',
])

<section class="section">
  <div class="wrap">

    <div class="toolbar" data-reveal>
      <nav class="segmented" aria-label="Bidang layanan">
        @foreach([
          ['publik.layanan', null, 'Semua Layanan ('.$totalLayanan.')'],
          ['publik.layanan.notaris', 'notaris', 'Notaris'],
          ['publik.layanan.ppat', 'ppat', 'PPAT'],
        ] as [$rute, $kunci, $label])
          <a href="{{ route($rute) }}" @if($bidang === $kunci) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
      </nav>

      <form class="toolbar-search" role="search" data-service-form>
        <label class="sr-only" for="cari-layanan">Cari nama layanan</label>
        <input id="cari-layanan" type="search" placeholder="Cari nama layanan" autocomplete="off">
      </form>
    </div>

    <p class="count" id="jumlah-layanan" aria-live="polite">{{ $layanans->count() }} layanan</p>

    <div data-reveal>
      @foreach($urutan as $key => $judulKelompok)
        @php $grup = $kelompok->get($key); @endphp
        @if($grup && $grup->isNotEmpty())
          <section class="layanan-kelompok" data-grup>
            <h2 class="layanan-kelompok-judul">{{ $judulKelompok }}</h2>
            <div class="layanan-grid">
              @foreach($grup as $layanan)
                @php
                  $guide = $panduanTerkait->get($layanan->id);
                  $tujuan = $guide ? route('panduan.show', $guide) : route('publik.layanan.show', $layanan);
                  $kunci = Str::lower($layanan->nama.' '.($layanan->kategori?->nama ?? '').' '.($guide?->ringkasan ?? ''));
                @endphp
                <a class="layanan-kartu" href="{{ $tujuan }}" data-service-item="{{ $kunci }}" style="--ic:{{ MenuLayanan::warna($layanan->kategori?->nama ?? '') }}">
                  <span class="svc-icon">@include('partials.ui-icon', ['name' => MenuLayanan::ikon($layanan->kategori?->nama ?? '')])</span>
                  <span class="nm">{{ $layanan->nama }}</span>
                  <span class="kt">{{ $guide ? 'Syarat Dokumen' : ($layanan->kategori?->nama ?? 'Lihat layanan') }}</span>
                </a>
              @endforeach
            </div>
          </section>
        @endif
      @endforeach
    </div>

    <div id="layanan-kosong" class="empty-state" @if($layanans->isNotEmpty()) hidden @endif>
      <h2>Tidak ada layanan yang cocok</h2>
      <p>Coba kata kunci lain, atau lihat seluruh panduan persyaratan.</p>
      <a class="btn btn-soft" href="{{ route('panduan.index') }}">Lihat panduan</a>
    </div>

    <p class="section-foot" data-reveal>
      Mencari persyaratan pengurusan lain?
      <a class="text-link" href="{{ route('panduan.index') }}">Telusuri panduan dokumen</a>
    </p>

  </div>
</section>

@push('scripts')
<script>
(() => {
  const form = document.querySelector('[data-service-form]');
  const input = document.getElementById('cari-layanan');
  const items = [...document.querySelectorAll('[data-service-item]')];
  const groups = [...document.querySelectorAll('[data-grup]')];
  const kosong = document.getElementById('layanan-kosong');
  const jumlah = document.getElementById('jumlah-layanan');
  if (!input) return;

  const saring = () => {
    const q = input.value.trim().toLocaleLowerCase('id');
    let n = 0;
    items.forEach(el => {
      el.hidden = !!q && !el.dataset.serviceItem.includes(q);
      if (!el.hidden) n++;
    });
    // Sembunyikan judul kelompok yang seluruh kartunya tersaring.
    groups.forEach(g => {
      g.hidden = ![...g.querySelectorAll('[data-service-item]')].some(el => !el.hidden);
    });
    kosong.hidden = n > 0;
    jumlah.textContent = n + ' layanan' + (q ? ' untuk "' + input.value.trim() + '"' : '');
  };

  input.addEventListener('input', saring);
  form?.addEventListener('submit', e => { e.preventDefault(); saring(); });
})();
</script>
@endpush

@endsection
