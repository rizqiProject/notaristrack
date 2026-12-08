<!DOCTYPE html>
<html lang="id">
<head>
  <title>Daftar persiapan — {{ $panduan->judul }}</title>
  @include('partials.cetak-head')
</head>
<body>
  <div class="print-tools">
    <button type="button" class="btn" data-nx-print>Cetak atau simpan PDF</button>
    <a class="btn btn-soft" href="{{ route('panduan.show', $panduan) }}">Kembali ke panduan</a>
  </div>

  <main class="print-page">
    <header>
      <p class="kicker">{{ config('kantor.nama_pendek') }} · {{ $panduan->groupLabel() }}</p>
      <h1>{{ $panduan->judul }}</h1>
      <p>{{ $panduan->ringkasan }}</p>
    </header>

    <p>{{ $panduan->cakupan }}</p>

    <div class="fill-row">
      <div><label>Nama</label><span class="fill-line"></span></div>
      <div><label>Tanggal</label><span class="fill-line"></span></div>
    </div>

    <h2>Dokumen persiapan</h2>
    <table class="print-table">
      <thead><tr><th style="width:44px">Siap</th><th>Dokumen</th><th style="width:34%">Catatan</th></tr></thead>
      <tbody>
        @foreach($panduan->body['documents'] as $doc)
          <tr>
            <td><span class="print-box" aria-hidden="true"></span></td>
            <td>{{ $doc['label'] }} @if($doc['conditional'])<small>(sesuai keadaan)</small>@endif</td>
            <td></td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <h2>Data untuk konsultasi</h2>
    @foreach($panduan->body['questions'] as $question)
      <div class="print-q"><strong>{{ $question['label'] }}</strong><span class="fill-line"></span></div>
    @endforeach

    <h2>Tahapan</h2>
    <ol>
      @foreach($panduan->body['stages'] as $stage)
        <li>{{ $stage['label'] }} — {{ $stage['actor'] }}. Hasil: {{ $stage['evidence'] }}.</li>
      @endforeach
    </ol>

    <h2>Hasil pengurusan</h2>
    <ul>
      @foreach($panduan->body['outputs'] as $output)<li>{{ $output }}</li>@endforeach
    </ul>
    <p style="margin-top:var(--sp-3)">Persyaratan tambahan dan cakupan penugasan ditentukan setelah pemeriksaan.</p>

    <h2>Rujukan</h2>
    <ul>
      @foreach($panduan->body['sources'] as $source)<li>{{ $source['name'] }} — {{ $source['url'] }}</li>@endforeach
    </ul>

    <p class="print-foot">Versi {{ $panduan->revision }} · Rujukan ditinjau {{ $panduan->body['research_date'] ?? '-' }}</p>
  </main>
</body>
</html>
