<?php echo '<'.chr(33).'DOCTYPE html>'; ?>
<html lang="id">
<head>
  <title>Bukti janji konsultasi {{ $booking->kode }}</title>
  @include('partials.studio-head')
  <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v=20261114-1">
  <style>
    @page { size: A4; margin: 16mm; }
    body { background: var(--paper); padding: var(--sp-6) var(--sp-4); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .slip-page { max-width: 600px; margin: 0 auto; }
    .slip-tools { display: flex; gap: var(--sp-3); flex-wrap: wrap; margin-bottom: var(--sp-4); }
    .slip-card { background: var(--bg); border: 1px solid var(--line); border-radius: var(--r-lg); box-shadow: var(--shadow); }
    .slip-card > header { padding: var(--sp-6) var(--sp-6) var(--sp-5); text-align: center; border-bottom: 1px solid var(--line); }
    .slip-card > header img { width: 56px; height: auto; margin: 0 auto var(--sp-3); }
    .slip-card > header p { margin: 0; font-family: var(--font-display); font-size: 15px; color: var(--ink-soft); }
    .slip-card > header h1 { font-family: var(--font-display); font-weight: 500; font-size: 26px; margin: var(--sp-2) 0 0; }
    .slip-body { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: var(--sp-6); align-items: center; padding: var(--sp-6); }
    .slip-code { text-align: center; }
    .slip-code .qr { display: inline-block; padding: 8px; border: 1px solid var(--line); border-radius: var(--r); background: #fff; }
    .slip-code .qr svg { display: block; width: 132px; height: 132px; }
    .slip-code strong { display: block; margin-top: var(--sp-2); font-family: var(--font-mono); font-size: 17px; font-weight: 500; letter-spacing: .04em; }
    .slip-body .data-list { margin: 0; }
    .slip-body .data-list > div { grid-template-columns: 110px minmax(0, 1fr); padding: 9px 0; }
    .slip-note { margin: 0 var(--sp-6) var(--sp-5); }
    .slip-card > footer { padding: var(--sp-5) var(--sp-6); text-align: center; font-size: 13.5px; color: var(--ink-soft); background: var(--paper); border-top: 1px solid var(--line); border-radius: 0 0 var(--r-lg) var(--r-lg); }
    .slip-card > footer p { margin: 0 0 4px; }
    .slip-card > footer strong { color: var(--ink); }
    @media (max-width: 560px) {
      .slip-body { grid-template-columns: minmax(0, 1fr); gap: var(--sp-4); padding: var(--sp-5); }
      .slip-note { margin: 0 var(--sp-5) var(--sp-5); }
    }
    @media print {
      body { background: #fff; padding: 0; }
      .slip-tools { display: none; }
      .slip-card { box-shadow: none; }
    }
  </style>
</head>
<body>
  <main class="slip-page">
    @php
      // Pengingat hanya untuk janji yang sudah terjadwal (bukan menunggu, ditolak, batal, atau selesai)
      $terjadwal = ! in_array($booking->status, ['menunggu', 'usulan_ulang', 'selesai', 'ditolak', 'dibatalkan', 'kedaluwarsa'], true);
      $mulai = $booking->tanggal->format('Ymd').'T'.str_replace(':', '', substr($booking->jam, 0, 5)).'00';
      $jadwalTeks = $booking->tanggal->locale('id')->translatedFormat('l, j F Y').' pukul '.substr($booking->jam, 0, 5).' WIB';
      // Berkas kalender (.ics) dibuat langsung di tautan, tanpa layanan luar. Lama acara ditulis satu jam sebagai perkiraan.
      $ics = implode("\r\n", [
          'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//'.config('kantor.nama_pendek').'//Janji Konsultasi//ID',
          'BEGIN:VEVENT', 'UID:'.$booking->kode.'@janji-konsultasi',
          'DTSTAMP:'.now('UTC')->format('Ymd\THis\Z'),
          'DTSTART;TZID=Asia/Jakarta:'.$mulai, 'DURATION:PT1H',
          'SUMMARY:Konsultasi di '.config('kantor.nama_pendek'),
          'LOCATION:'.str_replace(',', '\,', config('kantor.alamat')),
          'DESCRIPTION:Kode janji '.$booking->kode.'. Bawa KTP asli dan dokumen yang terkait.',
          'END:VEVENT', 'END:VCALENDAR',
      ]);
      $pesanWa = "Janji konsultasi di ".config('kantor.nama_pendek')."\n".$jadwalTeks."\nKode janji: ".$booking->kode."\nAlamat: ".config('kantor.alamat');
    @endphp
    <div class="slip-tools">
      <button type="button" class="btn" data-nx-print>Cetak atau simpan PDF</button>
      @if ($terjadwal)
        <a class="btn btn-soft" href="data:text/calendar;charset=utf-8,{{ rawurlencode($ics) }}" download="janji-{{ $booking->kode }}.ics">Simpan ke kalender</a>
        <a class="btn btn-soft" href="https://wa.me/?text={{ rawurlencode($pesanWa) }}" target="_blank" rel="noopener noreferrer">Kirim ke WhatsApp</a>
      @endif
      <a class="btn btn-soft" href="{{ route('klien.booking.index') }}">Kembali ke jadwal saya</a>
    </div>

    <article class="slip-card">
      <header>
        <img src="{{ asset('images/logo-notaris.jpeg') }}" alt="Logo kantor" width="683" height="1024">
        <p>{{ config('kantor.nama') }}</p>
        <h1>Bukti janji konsultasi</h1>
      </header>

      <div class="slip-body">
        <div class="slip-code">
          @if ($qr)
            <div class="qr" role="img" aria-label="Kode QR janji {{ $booking->kode }}">{!! $qr !!}</div>
          @endif
          <strong>{{ $booking->kode }}</strong>
        </div>

        <dl class="data-list">
          <div><dt>Nama</dt><dd>{{ $booking->user->name }}</dd></div>
          <div><dt>Layanan</dt><dd>{{ $booking->layanan->nama ?? '-' }}</dd></div>
          <div><dt>Jadwal</dt><dd>{{ $booking->tanggal->locale('id')->translatedFormat('j F Y') }} · {{ substr($booking->jam, 0, 5) }} WIB</dd></div>
          <div><dt>Status</dt><dd>@include('partials.badge-booking', ['status' => $booking->status])</dd></div>
          <div><dt>Dibuat</dt><dd>{{ $booking->created_at->format('d/m/Y H:i') }}</dd></div>
        </dl>
      </div>

      @if ($booking->catatan_admin)
        <p class="slip-note quote"><strong>Catatan kantor</strong>{{ $booking->catatan_admin }}</p>
      @endif

      @if ($booking->status === 'menunggu')
        <div class="slip-note callout-warn">
          <strong>Menunggu konfirmasi</strong>
          <p>
            Permintaan ini menunggu konfirmasi kantor hingga
            {{ $booking->batasKonfirmasi()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.
            Bila belum dikonfirmasi, permintaan kedaluwarsa dan riwayatnya tetap tersimpan.
          </p>
        </div>
      @endif

      <footer>
        <p><strong>Tunjukkan kode atau QR ini kepada petugas kantor saat datang.</strong></p>
        <p>{{ config('kantor.alamat') }}</p>
        <p>Telepon / WhatsApp: {{ config('kantor.telepon') }}</p>
      </footer>
    </article>
  </main>
</body>
</html>
