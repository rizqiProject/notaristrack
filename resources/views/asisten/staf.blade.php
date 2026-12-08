@extends('layouts.app')
@section('title', 'Bantuan penulisan')
@section('content')

<header class="app-head">
  <div>
    <p class="kicker">Pengelolaan kantor</p>
    <h1>Bantuan penulisan</h1>
    <p class="app-head-lead">Draf ringkasan, pesan WhatsApp, dan artikel. Semua hasil perlu diperiksa sebelum dipakai.</p>
  </div>
</header>

@include('partials.studio-errors')

<div class="callout-warn" style="margin-bottom:var(--sp-5)">
  <strong>Data yang dikirim ke AI</strong>
  <p>Hanya data anonim: kode berkas, layanan, tahap, dan jumlah hari. Nama klien, kontak, catatan, dan isi dokumen tidak pernah dikirim.</p>
</div>

<div class="report-grid">
  <section class="kb-panel">
    <div class="kb-panel-heading"><h2>Ringkasan pagi</h2></div>
    <p class="kb-muted">Prioritas hari ini dari angka berkas dan janji konsultasi.</p>
    <form method="POST" action="{{ route('asisten.staf.pagi') }}" style="margin-top:var(--sp-4)">
      @csrf
      <button class="btn btn-soft">Buat ringkasan</button>
    </form>
    @if ($hasil && $hasil['jenis'] === 'pagi')
      @include('asisten.hasil', ['hasil' => $hasil])
    @endif
  </section>

  <section class="kb-panel">
    <div class="kb-panel-heading"><h2>Draf pesan WhatsApp</h2></div>
    <p class="kb-muted">Draf tidak memuat nama klien dan alasan kekurangan dokumen. Tambahkan sendiri sebelum dikirim.</p>
    <form method="POST" action="{{ route('asisten.staf.wa') }}" style="margin-top:var(--sp-4)">
      @csrf
      <div class="field">
        <label for="asisten-berkas">Berkas yang dibahas</label>
        <select id="asisten-berkas" name="berkas_id" required>
          <option value="">Pilih berkas</option>
          @foreach ($berkasList as $b)
            <option value="{{ $b->id }}" @selected((string) ($input['berkas_id'] ?? '') === (string) $b->id)>{{ $b->kode }} — {{ $b->layanan->nama ?? '-' }} — {{ $b->klien->name ?? '-' }} — {{ $b->status->label() }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="asisten-jenis">Jenis pesan</label>
        <select id="asisten-jenis" name="jenis">
          <option value="kelengkapan" @selected(($input['jenis'] ?? '') === 'kelengkapan')>Pengingat kelengkapan dokumen</option>
          <option value="progres" @selected(($input['jenis'] ?? '') === 'progres')>Kabar perkembangan berkas</option>
          <option value="selesai" @selected(($input['jenis'] ?? '') === 'selesai')>Berkas selesai / dokumen diserahkan</option>
        </select>
      </div>
      <button class="btn btn-soft">Buat draf</button>
    </form>

    @if ($hasil && $hasil['jenis'] === 'wa')
      <div class="ai-result">
        <p class="ai-result-meta">
          {{ $hasil['ai'] ? 'Dibuat oleh AI. Periksa dan ubah dulu sebelum dikirim.' : 'Teks otomatis tanpa AI (AI tidak tersedia: '.$hasil['galat'].').' }}
        </p>
        <div class="field">
          <label for="draft">Draf pesan yang dapat disunting</label>
          <textarea id="draft" rows="6">{{ $hasil['teks'] }}</textarea>
        </div>
        @if ($hasil['nomor'] !== '')
          <button type="button" class="btn btn-sm" data-wa-nomor="{{ $hasil['nomor'] }}">Buka WhatsApp</button>
        @else
          <p class="field-hint">Klien ini belum punya nomor telepon di profilnya, jadi tombol WhatsApp tidak tersedia. Salin teks di atas secara manual.</p>
        @endif
      </div>
    @endif
  </section>
</div>

<section class="kb-panel">
  <div class="kb-panel-heading"><h2>Draf artikel edukasi</h2></div>
  <p class="kb-muted">Draf wajib ditinjau Notaris sebelum diterbitkan. Perhatikan Kode Etik soal promosi.</p>
  <form method="POST" action="{{ route('asisten.staf.artikel') }}" class="filter-bar" style="margin:var(--sp-4) 0 0;padding:0;border:0">
    @csrf
    <label class="sr-only" for="asisten-topik">Topik artikel</label>
    <input id="asisten-topik" type="text" name="topik" maxlength="150" value="{{ $input['topik'] ?? '' }}" placeholder="Contoh: perbedaan CV dan PT" required>
    <button class="btn btn-soft">Buat draf</button>
  </form>
  @if ($hasil && $hasil['jenis'] === 'artikel')
    @include('asisten.hasil', ['hasil' => $hasil])
    <form method="POST" action="{{ route('artikel.kelola.dari-ai') }}" style="margin-top:var(--sp-3)">
      @csrf
      <textarea name="teks" hidden aria-hidden="true">{{ $hasil['teks'] }}</textarea>
      <button class="btn btn-sm">Simpan sebagai draf artikel</button>
    </form>
  @endif
</section>

@push('scripts')
<script>
document.querySelectorAll('[data-wa-nomor]').forEach(tombol => {
  tombol.addEventListener('click', () => {
    const teks = document.getElementById('draft')?.value ?? '';
    window.open('https://wa.me/' + tombol.dataset.waNomor + '?text=' + encodeURIComponent(teks), '_blank', 'noopener');
  });
});
</script>
@endpush
@endsection
