{{--
  Dasbor klien. Urutan informasi:
  1) hal yang perlu dilengkapi klien (bila ada), 2) daftar pengurusan,
  3) ringkasan angka dan jadwal konsultasi di kolom samping.
--}}
@php
  $visiblePreparations = $actionPreparations->filter(fn ($p) => ! $p->berkas_id || ! $actionCases->contains('id', $p->berkas_id));
  $needed = $actionCases->count() + $visiblePreparations->count() + $bookingActions->count();
  $namaDepan = \Illuminate\Support\Str::of(auth()->user()->name)->before(' ');
@endphp

@include('partials.meja-kerja', [
  'mejaPeran' => 'klien',
  'mejaJudul' => $needed ? $needed.' hal perlu Anda lengkapi' : ($cases->isNotEmpty() ? 'Pengurusan Anda sedang berjalan' : 'Belum ada pengurusan atas nama Anda'),
  'mejaKet' => $needed ? 'Lihat daftarnya di bawah, lalu lengkapi satu per satu.' : ($cases->isNotEmpty() ? 'Belum ada yang perlu Anda lakukan. Kabar terbaru tampil di halaman ini.' : 'Mulai dengan mengajukan jadwal konsultasi.'),
  'mejaAksi' => $needed
    ? [['Lihat yang perlu dilengkapi', '#judul-tindakan', true], ['Ajukan konsultasi', route('klien.booking.create')]]
    : [['Ajukan konsultasi', route('klien.booking.create'), true], ['Lihat persyaratan', route('panduan.index')]],
])

@if($needed)
  <section class="action-band" aria-labelledby="judul-tindakan">
    <header class="action-band-head">
      <h2 id="judul-tindakan">Perlu tindakan Anda</h2>
      <span class="reg">{{ $needed }}</span>
    </header>
    <ul class="work-list">
      @foreach($actionCases as $b)
        <li>
          <a class="work-row" href="{{ route('klien.berkas.show',$b) }}#dokumen">
            <span>
              <strong>{{ $b->layanan?->nama ?? 'Pengurusan dokumen' }}</strong>
              <small><span class="reg">{{ $b->nomorTampil() }}</span> · Ada dokumen atau keterangan yang perlu dilengkapi.</small>
            </span>
            <span class="work-go">Lengkapi @include('partials.ui-icon',['name'=>'arrow'])</span>
          </a>
        </li>
      @endforeach
      @foreach($visiblePreparations as $p)
        <li>
          <a class="work-row" href="{{ route('persiapan.show',$p) }}">
            <span>
              <strong>{{ $p->judul }}</strong>
              <small>Periksa daftar persiapan atau catatan dari kantor.</small>
            </span>
            <span class="work-go">Buka persiapan @include('partials.ui-icon',['name'=>'arrow'])</span>
          </a>
        </li>
      @endforeach
      @foreach($bookingActions as $j)
        <li>
          <a class="work-row" href="{{ route('klien.booking.index') }}">
            <span>
              <strong>Kantor mengusulkan waktu konsultasi baru</strong>
              <small><span class="reg">{{ $j->usulan_tanggal?->format('d/m/Y') }} · {{ substr($j->usulan_jam, 0, 5) }} WIB</span></small>
            </span>
            <span class="work-go">Tinjau usulan @include('partials.ui-icon',['name'=>'arrow'])</span>
          </a>
        </li>
      @endforeach
    </ul>
  </section>
@endif

<div class="dash-grid">
  <section class="panel-box" aria-labelledby="judul-pengurusan">
    <header class="box-head">
      <h2 id="judul-pengurusan">Pengurusan saya</h2>
      <a class="nx-text-link" style="margin-left:auto" href="{{ route('klien.berkas.index') }}">Lihat semua @include('partials.ui-icon',['name'=>'arrow'])</a>
    </header>

    @if($cases->isNotEmpty())
      <ul class="case-list">
        @foreach($cases as $berkas)
          <li>
            <article class="case-row">
              <div>
                <div class="case-top">
                  <span class="reg">No. {{ $berkas->nomorTampil() }}</span>
                  @include('partials.badge-status',['status'=>$berkas->status, 'labelStatus'=>\App\Support\StatusPelacakan::label($berkas->status)])
                </div>
                <h3><a href="{{ route('klien.berkas.show',$berkas) }}">{{ $berkas->layanan?->nama ?? 'Pengurusan dokumen' }}</a></h3>
                <p class="case-meta">
                  <span>Posisi: <b>{{ \App\Support\StatusPelacakan::posisi($berkas->status, $berkas->posisi_berkas) }}</b></span>
                  <span>Perkiraan selesai: <b>{{ $berkas->target_selesai?->format('d/m/Y') ?? 'menunggu konfirmasi kantor' }}</b></span>
                </p>
              </div>
              <div class="case-links">
                <a class="nx-text-link" href="{{ route('klien.berkas.show',$berkas) }}">Detail @include('partials.ui-icon',['name'=>'arrow'])</a>
                <a class="nx-text-link" href="{{ route('klien.berkas.show',$berkas) }}#dokumen">Dokumen</a>
              </div>
            </article>
          </li>
        @endforeach
      </ul>
    @else
      <div class="empty-line">
        <p style="margin:0 0 var(--sp-3)">Belum ada berkas pengurusan atas nama Anda.</p>
        <a class="btn btn-sm" href="{{ route('klien.booking.create') }}">Ajukan konsultasi</a>
      </div>
    @endif
  </section>

  <div class="dash-col">
    <nav class="stat-strip" style="--n:3;margin:0" aria-label="Ringkasan angka">
      @foreach($stats as $stat)
        <a class="stat" href="{{ $stat['url'] }}">
          <span>{{ $stat['label'] }}</span>
          <strong data-count>{{ $stat['value'] }}</strong>
        </a>
      @endforeach
    </nav>

    <section class="panel-box" aria-labelledby="judul-jadwal">
      <header class="box-head"><h2 id="judul-jadwal">Jadwal konsultasi</h2></header>
      @if($bookings->isNotEmpty())
        <ul class="agenda">
          @foreach($bookings as $j)
            <li>
              <time>{{ ($j->usulan_tanggal ?? $j->tanggal)->locale('id')->translatedFormat('j M') }}<strong>{{ substr($j->usulan_jam ?? $j->jam, 0, 5) }}</strong></time>
              <div>
                <strong>{{ $j->layanan?->nama }}</strong>
                <small>{{ \App\Models\BookingKonsultasi::STATUS[$j->status] }}</small>
              </div>
            </li>
          @endforeach
        </ul>
      @else
        <p class="empty-line">Belum ada jadwal mendatang.</p>
      @endif
      <p style="margin:var(--sp-3) 0 0"><a class="nx-text-link" href="{{ route('klien.booking.index') }}">Lihat jadwal dan riwayat @include('partials.ui-icon',['name'=>'arrow'])</a></p>
    </section>

  </div>
</div>
