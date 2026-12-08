{{-- Kartu samping halaman keterangan umum. Parameter: $diperiksa (teks bulan dan tahun). --}}
<aside class="doc-aside" aria-label="Keterangan halaman">
  <div class="aside-card">
    <p class="kicker">Terakhir diperiksa</p>
    <h2>{{ $diperiksa }}</h2>
    <p>Halaman ini berisi keterangan umum. Kelengkapan dan perhitungan untuk tiap pengurusan dikonfirmasi oleh kantor.</p>
    <a class="btn btn-soft" href="{{ route('panduan.index') }}">Lihat panduan persyaratan</a>
  </div>
  <a class="aside-link" href="{{ route('publik.informasi') }}">
    <span><strong>Keterangan umum lainnya</strong><small>Kunjungan, pajak, sertipikat elektronik, badan usaha</small></span>
    @include('partials.ui-icon',['name'=>'arrow'])
  </a>
  <a class="aside-link" href="{{ route('booking.mulai') }}">
    <span><strong>Ajukan konsultasi</strong><small>Bicarakan keadaan pengurusan Anda dengan kantor</small></span>
    @include('partials.ui-icon',['name'=>'arrow'])
  </a>
</aside>
