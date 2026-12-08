{{--
  Dasbor staf. Urutan informasi:
  1) tindakan cepat, 2) angka, 3) arahan Notaris/PPAT (bila ada),
  4) pekerjaan yang perlu ditangani + jadwal, 5) daftar berkas berjalan.
--}}
@php
  $tambah = fn ($n) => $n >= 8 ? '8+' : (string) $n;
@endphp

@php
  $jumlahTangani = $perbaikan->count() + $unggahan->count() + $followups->count() + $bookings->count();
  $ikonStat = ['folder', 'clock', 'alert', 'calendar'];
@endphp
@include('partials.meja-kerja', [
  'mejaPeran' => 'staf',
  'mejaJudul' => $jumlahTangani > 0 ? $tambah($jumlahTangani).' hal perlu ditangani hari ini' : 'Semua pekerjaan hari ini sudah ditangani',
  'mejaKet' => $saya ? 'Menampilkan pekerjaan yang ditugaskan kepada Anda.' : 'Menampilkan seluruh pekerjaan kantor.',
  'mejaAksi' => [['Catat berkas baru', route('berkas.create'), true], ['Klien datang langsung', route('kantor.klien.create')]],
])

<nav class="stat-strip" aria-label="Ringkasan angka">
  @foreach($stats as $s)
    @php
      $nada = $s['value'] > 0 ? [1 => 'tunggu', 2 => 'bahaya', 3 => 'tunggu'][$loop->index] ?? null : null;
    @endphp
    <a class="stat" href="{{ $s['url'] }}" @if($nada) data-tone="{{ $nada }}" @endif>
      <i aria-hidden="true">@include('partials.ui-icon',['name'=>$ikonStat[$loop->index] ?? 'folder'])</i>
      <span>{{ $s['label'] }}</span>
      <strong data-count>{{ $s['value'] }}</strong>
    </a>
  @endforeach
</nav>

@if($perbaikan->isNotEmpty())
  <section class="action-band" id="arahan" aria-labelledby="judul-arahan">
    <header class="action-band-head">
      <h2 id="judul-arahan">Arahan Notaris/PPAT perlu ditindaklanjuti</h2>
      <span class="reg">{{ $tambah($perbaikan->count()) }}</span>
    </header>
    <blockquote>“{{ \Illuminate\Support\Str::limit($perbaikan->first()->catatan_pemeriksaan, 220) }}”</blockquote>
    <ul class="work-list">
      @foreach($perbaikan as $b)
        <li>
          <a class="work-row" href="{{ route('berkas.show',$b) }}#pemeriksaan">
            <span>
              <strong><span class="reg">{{ $b->nomorTampil() }}</span> · {{ $b->layanan?->nama }}</strong>
              <small>{{ $b->klien?->name }}</small>
            </span>
            <span class="work-go">Tindak lanjuti @include('partials.ui-icon',['name'=>'arrow'])</span>
          </a>
        </li>
      @endforeach
    </ul>
  </section>
@endif

<div class="dash-grid">
  <section class="panel-box" aria-labelledby="judul-tangani">
    <header class="box-head">
      <h2 id="judul-tangani">Perlu ditangani</h2>
      <form class="toggle-mine" method="GET" action="{{ route('dashboard') }}">
        <label class="check">
          <input type="checkbox" name="saya" value="1" @checked($saya) onchange="this.form.submit()">
          Hanya tugas saya
        </label>
        <noscript><button class="nx-text-link">Terapkan</button></noscript>
      </form>
    </header>

    @if($unggahan->isEmpty() && $followups->isEmpty())
      <p class="empty-line empty-beres">Tidak ada unggahan atau tindak lanjut yang menunggu.</p>
    @endif

    @if($unggahan->isNotEmpty())
    <div class="work-group" id="unggahan">
      <header><h3>Unggahan menunggu pemeriksaan</h3><span class="reg">{{ $tambah($unggahan->count()) }}</span></header>
      @if($unggahan->isNotEmpty())
        <ul class="work-list">
          @foreach($unggahan as $d)
            <li>
              <a class="work-row" href="{{ route('berkas.show',$d->berkas) }}#dokumen">
                <span>
                  <strong>{{ $d->nama_asli }}</strong>
                  <small><span class="reg">{{ $d->berkas->nomorTampil() }}</span> · {{ $d->berkas->klien?->name }}</small>
                </span>
                <span class="work-go">Periksa @include('partials.ui-icon',['name'=>'arrow'])</span>
              </a>
            </li>
          @endforeach
        </ul>
      @endif
    </div>
    @endif

    @if($followups->isNotEmpty())
    <div class="work-group" id="tindak-lanjut">
      <header>
        <h3>Tindak lanjut jatuh tempo</h3><span class="reg">{{ $tambah($followups->count()) }}</span>
        <a class="nx-text-link" href="{{ route('persiapan.index',['followup'=>'due']) }}">Lihat semua</a>
      </header>
      @if($followups->isNotEmpty())
        <ul class="work-list">
          @foreach($followups as $p)
            <li>
              <a class="work-row" href="{{ route('persiapan.show',$p) }}">
                <span>
                  <strong>{{ $p->judul }}</strong>
                  <small>
                    <span class="reg">{{ $p->follow_up_at->format('d/m/Y') }}</span> · {{ $p->owner?->name }}
                    — {{ $p->next_action ?: 'Tindakan berikutnya belum dicatat.' }}
                  </small>
                </span>
                <span class="work-go">
                  {{ $p->waiting_on ? 'Menunggu '.\App\Models\PersiapanLayanan::WAITING[$p->waiting_on] : 'Buka' }}
                  @include('partials.ui-icon',['name'=>'arrow'])
                </span>
              </a>
            </li>
          @endforeach
        </ul>
      @endif
    </div>
    @endif
  </section>

  <div class="dash-col">
    <section class="panel-box" aria-labelledby="judul-konsultasi">
      <header class="box-head">
        <h2 id="judul-konsultasi">Permintaan konsultasi</h2>
        <span class="reg">{{ $bookings->count() }}</span>
      </header>
      @if($bookings->isNotEmpty())
        <ul class="agenda">
          @foreach($bookings as $j)
            <li>
              <time>{{ ($j->usulan_tanggal ?? $j->tanggal)->locale('id')->translatedFormat('j M') }}<strong>{{ substr($j->usulan_jam ?? $j->jam, 0, 5) }}</strong></time>
              <div>
                <strong>{{ $j->user?->name }}</strong>
                <small>{{ $j->layanan?->nama }} · {{ \App\Models\BookingKonsultasi::STATUS[$j->status] }}</small>
              </div>
            </li>
          @endforeach
        </ul>
      @else
        <p class="empty-line">Belum ada permintaan yang menunggu tanggapan.</p>
      @endif
      <p style="margin:var(--sp-3) 0 0"><a class="nx-text-link" href="{{ route('booking.index') }}">Kelola jadwal @include('partials.ui-icon',['name'=>'arrow'])</a></p>
    </section>

  </div>
</div>

<section class="panel-box" style="margin-top:var(--sp-5)" aria-labelledby="judul-berjalan">
  <header class="box-head">
    <h2 id="judul-berjalan">Berkas berjalan</h2>
    <a class="nx-text-link" style="margin-left:auto" href="{{ route('berkas.index') }}">Semua berkas @include('partials.ui-icon',['name'=>'arrow'])</a>
  </header>
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr><th>Nomor</th><th>Klien</th><th>Layanan</th><th>Tahap &amp; posisi</th><th>Penanggung jawab</th><th><span class="sr-only">Tindakan</span></th></tr>
      </thead>
      <tbody>
        @forelse($cases as $b)
          <tr>
            <td><span class="reg">{{ $b->nomorTampil() }}</span><small>Dicatat {{ $b->created_at->format('d/m/Y') }}</small></td>
            <td data-label="Klien"><strong>{{ $b->klien?->name }}</strong></td>
            <td data-label="Layanan">{{ $b->layanan?->nama }}</td>
            <td data-label="Tahap & posisi">
              @include('partials.badge-status',['status'=>$b->status])
              <small>{{ \App\Support\StatusPelacakan::posisi($b->status, $b->posisi_berkas) }}</small>
            </td>
            <td data-label="Penanggung jawab">{{ $b->staf?->name ?? 'Belum ditetapkan' }}</td>
            <td><a class="nx-text-link" href="{{ route('berkas.show',$b) }}">Buka @include('partials.ui-icon',['name'=>'arrow'])</a></td>
          </tr>
        @empty
          <tr><td colspan="6"><p class="empty-line">Belum ada pengurusan berjalan dalam daftar ini.</p></td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
