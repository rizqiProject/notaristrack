<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Berkas {{ $periode }}</title>
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; }
  h1 { font-size: 15px; margin: 0 0 2px 0; }
  h2 { font-size: 11px; margin: 14px 0 4px 0; }
  p { margin: 2px 0; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
  th, td { border: 1px solid #cbd5e1; padding: 3px 5px; text-align: left; }
  th { background-color: #e2e8f0; }
  .angka { text-align: right; }
  .kecil { color: #64748b; font-size: 8px; }
</style>
</head>
<body>
  <h1>Laporan Berkas - Portal Kantor Notaris</h1>
  <p>Periode: <b>{{ $periode }}</b> &nbsp;|&nbsp; Layanan: <b>{{ $namaLayanan }}</b> · Bidang: <b>{{ $namaBidang }}</b> &nbsp;|&nbsp; Berdasarkan tanggal berkas diterima</p>
  <p class="kecil">Dicetak oleh {{ auth()->user()->name }} pada {{ now()->format('d/m/Y H:i') }}. Dokumen internal kantor, memuat nama klien. Jangan disebarkan.</p>

  <h2>Ringkasan</h2>
  <table>
    <tr>
      <th>Total berkas</th><th>Selesai</th><th>Masih berjalan</th><th>Terlambat</th><th>Menunggu klien</th><th>Rata-rata hari selesai</th>
    </tr>
    <tr>
      <td class="angka">{{ $ringkas['total'] }}</td>
      <td class="angka">{{ $ringkas['selesai'] }}</td>
      <td class="angka">{{ $ringkas['berjalan'] }}</td>
      <td class="angka">{{ $ringkas['terlambat'] }}</td>
      <td class="angka">{{ $ringkas['menunggu_klien'] }}</td>
      <td class="angka">{{ $ringkas['rata_hari'] === null ? '-' : $ringkas['rata_hari'] }}</td>
    </tr>
  </table>

  @if (count($perBulan) > 0)
    <h2>Rekap per Bulan</h2>
    <table>
      <tr><th>Bulan</th><th>Total</th><th>Selesai</th><th>Berjalan</th><th>Terlambat</th></tr>
      @foreach ($perBulan as $x)
        <tr>
          <td>{{ $x['bulan'] }}</td>
          <td class="angka">{{ $x['total'] }}</td>
          <td class="angka">{{ $x['selesai'] }}</td>
          <td class="angka">{{ $x['berjalan'] }}</td>
          <td class="angka">{{ $x['terlambat'] }}</td>
        </tr>
      @endforeach
    </table>
  @endif

  <h2>Rekap per Layanan</h2>
  <table>
    <tr><th>Layanan</th><th>Total</th><th>Selesai</th><th>Berjalan</th><th>Terlambat</th></tr>
    @forelse ($perLayanan as $x)
      <tr>
        <td>{{ $x['nama'] }}<br><small>{{ $x['bidang'] }}</small></td>
        <td class="angka">{{ $x['total'] }}</td>
        <td class="angka">{{ $x['selesai'] }}</td>
        <td class="angka">{{ $x['berjalan'] }}</td>
        <td class="angka">{{ $x['terlambat'] }}</td>
      </tr>
    @empty
      <tr><td colspan="5">Tidak ada berkas pada periode ini.</td></tr>
    @endforelse
  </table>

  <h2>Daftar Berkas</h2>
  <table>
    <tr>
      <th>No</th><th>Kode</th><th>Klien</th><th>Layanan</th><th>Status</th>
      <th>Masuk</th><th>Target</th><th>Selesai</th><th>Penanggung Jawab</th><th>Terlambat</th>
    </tr>
    @forelse ($baris as $i => $r)
      <tr>
        <td>{{ $i + 1 }}</td>
        <td>{{ $r['kode'] }}</td>
        <td>{{ $r['klien'] }}</td>
        <td>{{ $r['layanan'] }}<br><small>{{ $r['bidang'] }}</small></td>
        <td>{{ $r['status'] }}</td>
        <td>{{ $r['masuk'] }}</td>
        <td>{{ $r['target'] }}</td>
        <td>{{ $r['selesai'] }}</td>
        <td>{{ $r['staf'] }}</td>
        <td>{{ $r['terlambat'] }}</td>
      </tr>
    @empty
      <tr><td colspan="10">Tidak ada berkas pada periode ini.</td></tr>
    @endforelse
  </table>
</body>
</html>
