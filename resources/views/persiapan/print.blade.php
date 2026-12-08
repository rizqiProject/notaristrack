<!DOCTYPE html>
<html lang="id">
<head>
  <title>Persiapan — {{ $persiapan->judul }}</title>
  @include('partials.cetak-head')
</head>
<body>
  <div class="print-tools">
    <button type="button" class="btn" data-nx-print>Cetak atau simpan PDF</button>
    <a class="btn btn-soft" href="{{ route('persiapan.show', $persiapan) }}">Kembali</a>
  </div>

  <main class="print-page">
    <header>
      <p class="kicker">{{ config('kantor.nama_pendek') }} · {{ $persiapan->snapshot['judul'] }} · versi {{ $persiapan->snapshot['revision'] }}</p>
      <h1>{{ $persiapan->judul }}</h1>
      <p>{{ \App\Models\PersiapanLayanan::STATUSES[$persiapan->status] }} · {{ $persiapan->activeLabel() }}</p>
      @if($persiapan->next_action)<p><strong>Tindakan berikutnya:</strong> {{ $persiapan->next_action }}</p>@endif
    </header>

    <h2>Data awal</h2>
    <dl class="data-list">
      @foreach($persiapan->snapshot['body']['questions'] as $question)
        <div><dt>{{ $question['label'] }}</dt><dd>{{ $persiapan->answers[$question['id']] ?? 'Belum diisi' }}</dd></div>
      @endforeach
    </dl>

    <h2>Daftar dokumen</h2>
    <table class="print-table">
      <thead><tr><th>Dokumen</th><th>Ketersediaan</th><th>Pemeriksaan</th><th>Catatan</th></tr></thead>
      <tbody>
        @foreach($persiapan->snapshot['body']['documents'] as $doc)
          @php($baris = $persiapan->checklist[$doc['id']])
          <tr>
            <td>{{ $doc['label'] }}</td>
            <td>{{ $baris['ready'] === 'siap' ? 'Siap' : 'Belum siap' }}</td>
            <td>{{ \App\Models\PersiapanLayanan::REVIEWS[$baris['review']] }}</td>
            <td>{{ $baris['note'] }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <h2>Tahapan</h2>
    <ol>
      @foreach($persiapan->snapshot['body']['stages'] as $stage)
        <li>{{ $stage['label'] }} — {{ \App\Models\PersiapanLayanan::STAGES[$persiapan->stages[$stage['id']]['state']] }}. {{ $persiapan->stages[$stage['id']]['evidence'] ?? '' }}</li>
      @endforeach
    </ol>

    <p class="print-foot">Dicetak {{ now()->format('d/m/Y H:i') }}. Data persiapan ini digunakan untuk pemeriksaan pengurusan terkait.</p>
  </main>
</body>
</html>
