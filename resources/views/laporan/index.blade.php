@extends('layouts.app')
@section('title', 'Laporan kantor')
@section('content')

<header class="app-head">
  <div>
    <p class="kicker">Pengelolaan kantor</p>
    <h1>Laporan berkas</h1>
    <p class="app-head-lead">{{ $periode }} · {{ $namaLayanan }} · {{ $namaBidang }}. Dihitung berdasarkan tanggal berkas diterima.</p>
  </div>
</header>

@include('partials.studio-errors')

<form method="GET" action="{{ route('laporan.index') }}" class="filter-bar" aria-label="Periode laporan">
  <label class="sr-only" for="lap-tahun">Tahun</label>
  <select id="lap-tahun" name="tahun">
    @foreach ($tahunList as $t)
      <option value="{{ $t }}" @selected($f['tahun'] === $t)>{{ $t }}</option>
    @endforeach
  </select>
  <label class="sr-only" for="lap-bulan">Bulan</label>
  <select id="lap-bulan" name="bulan">
    <option value="">Semua bulan</option>
    @foreach ($namaBulan as $no => $nm)
      <option value="{{ $no }}" @selected($f['bulan'] === $no)>{{ $nm }}</option>
    @endforeach
  </select>
  <label class="sr-only" for="lap-layanan">Layanan</label>
  <select id="lap-layanan" name="layanan_id">
    <option value="">Semua layanan</option>
    @include('partials.pilihan-layanan', ['dipilih' => $f['layanan_id'], 'tampilkanEstimasi' => false])
  </select>
  <label class="sr-only" for="bidang-laporan">Bidang</label>
  <select id="bidang-laporan" name="bidang">
    <option value="">Semua bidang</option>
    @foreach (\App\Enums\BidangLayanan::pilihanFilter() as $nilai => $label)
      <option value="{{ $nilai }}" @selected($f['bidang'] === $nilai)>{{ $label }}</option>
    @endforeach
  </select>
  <button class="btn btn-soft">Tampilkan</button>
  <span class="row-actions" style="margin-left:auto">
    <button class="link-btn" formaction="{{ route('laporan.pdf') }}">Unduh PDF</button>
    <button class="link-btn" formaction="{{ route('laporan.excel') }}">Unduh Excel</button>
  </span>
</form>

<div class="stat-strip" style="--n:5">
  <div class="stat"><span>Total berkas</span><strong>{{ $ringkas['total'] }}</strong></div>
  <div class="stat" @if($ringkas['selesai'] > 0) data-tone="selesai" @endif><span>Selesai</span><strong>{{ $ringkas['selesai'] }}</strong></div>
  <div class="stat"><span>Masih berjalan</span><strong>{{ $ringkas['berjalan'] }}</strong></div>
  <div class="stat" @if($ringkas['terlambat'] > 0) data-tone="bahaya" @endif><span>Melewati perkiraan</span><strong>{{ $ringkas['terlambat'] }}</strong></div>
  <div class="stat"><span>Rata-rata hari selesai</span><strong>{{ $ringkas['rata_hari'] ?? '–' }}</strong></div>
</div>

<p class="field-hint" style="margin:calc(var(--sp-3) * -1) 0 var(--sp-5)">SKMHT masuk dalam filter Notaris maupun PPAT. Pilihan semua bidang menghitung setiap berkas satu kali.</p>

<div class="report-grid">
  @if (count($perBulan) > 0)
    <section class="kb-panel">
      <div class="kb-panel-heading"><h2>Rekap per bulan</h2></div>
      <div class="table-scroll">
        <table class="data-table num-table">
          <thead><tr><th scope="col">Bulan</th><th scope="col">Total</th><th scope="col">Selesai</th><th scope="col">Berjalan</th><th scope="col">Terlambat</th></tr></thead>
          <tbody>
            @foreach ($perBulan as $x)
              <tr>
                <td>{{ $x['bulan'] }}</td>
                <td>{{ $x['total'] }}</td>
                <td>{{ $x['selesai'] }}</td>
                <td>{{ $x['berjalan'] }}</td>
                <td @if($x['terlambat'] > 0) class="late" @endif>{{ $x['terlambat'] }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif

  <section class="kb-panel">
    <div class="kb-panel-heading"><h2>Rekap per layanan</h2></div>
    <div class="table-scroll">
      <table class="data-table num-table">
        <thead><tr><th scope="col">Layanan</th><th scope="col">Total</th><th scope="col">Selesai</th><th scope="col">Berjalan</th><th scope="col">Terlambat</th></tr></thead>
        <tbody>
          @forelse ($perLayanan as $x)
            <tr>
              <td>{{ $x['nama'] }}<small>{{ $x['bidang'] }}</small></td>
              <td>{{ $x['total'] }}</td>
              <td>{{ $x['selesai'] }}</td>
              <td>{{ $x['berjalan'] }}</td>
              <td @if($x['terlambat'] > 0) class="late" @endif>{{ $x['terlambat'] }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="empty-cell">Tidak ada berkas pada periode ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
</div>

<section class="kb-panel">
  <div class="kb-panel-heading">
    <h2>Daftar berkas</h2>
    @if (count($baris) > 100)<span class="kb-muted">100 dari {{ count($baris) }} berkas · PDF dan Excel memuat semuanya</span>@endif
  </div>
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th scope="col">Kode</th><th scope="col">Klien</th><th scope="col">Layanan</th><th scope="col">Status</th>
          <th scope="col">Masuk</th><th scope="col">Target</th><th scope="col">Selesai</th><th scope="col">Terlambat</th>
        </tr>
      </thead>
      <tbody>
        @forelse (array_slice($baris, 0, 100) as $r)
          <tr>
            <td><span class="reg">{{ $r['kode'] }}</span></td>
            <td>{{ $r['klien'] }}</td>
            <td>{{ $r['layanan'] }}<small>{{ $r['bidang'] }}</small></td>
            <td>{{ $r['status'] }}</td>
            <td><span class="reg">{{ $r['masuk'] }}</span></td>
            <td><span class="reg">{{ $r['target'] }}</span></td>
            <td><span class="reg">{{ $r['selesai'] }}</span></td>
            <td>{{ $r['terlambat'] }}</td>
          </tr>
        @empty
          <tr><td colspan="8" class="empty-cell">Tidak ada berkas pada periode ini.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
