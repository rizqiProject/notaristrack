@extends('layouts.app')
@section('title','Jadwal konsultasi')
@section('content')

<header class="app-head">
  <div>
    <p class="kicker">Agenda kantor</p>
    <h1>Jadwal konsultasi</h1>
    <p class="app-head-lead">Konfirmasikan waktu yang tersedia atau tawarkan alternatif kepada klien.</p>
  </div>
</header>

@include('partials.studio-errors')

<form method="GET" class="filter-bar" role="search" aria-label="Saring jadwal">
  <label class="sr-only" for="q">Kode permintaan atau nama klien</label>
  <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Kode permintaan atau nama klien">
  <label class="sr-only" for="status">Status</label>
  <select id="status" name="status">
    <option value="">Semua status</option>
    @foreach(\App\Models\BookingKonsultasi::STATUS as $value => $label)
      <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
    @endforeach
  </select>
  <button class="btn btn-soft">Tampilkan</button>
  @if($q || $status)
    <a class="text-link" href="{{ route('booking.index') }}">Hapus filter</a>
  @endif
</form>

<p class="list-meta"><span>{{ $items->total() }} permintaan</span></p>

<div class="card-grid">
  @forelse($items as $b)
    @php($aksi = \App\Models\BookingKonsultasi::TRANSISI[$b->status] ?? [])
    <article class="kb-panel booking-card">
      <div class="booking-card-top">
        <span class="reg">{{ $b->kode }}</span>
        @include('partials.badge-booking', ['status' => $b->status])
      </div>

      <h3>
        {{ $b->user?->name ?? 'Klien tidak tersedia' }}
        <small>{{ $b->layanan?->nama ?? 'Layanan belum dipilih' }}</small>
      </h3>

      <dl class="booking-when">
        <div>
          <dt>{{ $b->status === 'dikonfirmasi' ? 'Jadwal' : 'Waktu diminta' }}</dt>
          <dd>{{ $b->tanggal->format('d/m/Y') }} · {{ substr($b->jam, 0, 5) }} WIB</dd>
        </div>
        <div>
          <dt>Kontak</dt>
          <dd>{{ $b->user?->no_telp ?: ($b->user?->email ?: 'Belum tercatat') }}</dd>
        </div>
      </dl>

      @if($b->status === 'usulan_ulang')
        <div class="callout-warn">
          <strong>Waktu pengganti ditawarkan</strong>
          <p>{{ $b->usulan_tanggal?->format('d/m/Y') }} · {{ substr($b->usulan_jam, 0, 5) }} WIB. Menunggu persetujuan klien.</p>
        </div>
      @endif

      @if($b->status === 'kedaluwarsa')
        <p class="kb-muted">Waktu yang diajukan telah lewat sebelum jadwal dikonfirmasi. Riwayat permintaan tetap disimpan.</p>
      @endif

      @if($b->catatan)
        <p class="quote"><strong>Keperluan klien</strong>{{ $b->catatan }}</p>
      @endif
      @if($b->catatan_admin)
        <p class="quote"><strong>Catatan kantor</strong>{{ $b->catatan_admin }}</p>
      @endif

      @if(count($aksi))
        <details class="fold" @if($b->status === 'menunggu') open @endif>
          <summary>Tanggapi permintaan</summary>
          <div class="fold-body">
            <form method="POST" action="{{ route('booking.status', $b) }}">
              @csrf @method('PUT')
              <div class="field">
                <label for="status-{{ $b->id }}">Tanggapan</label>
                <select id="status-{{ $b->id }}" name="status" required>
                  <option value="">Pilih tanggapan</option>
                  @foreach($aksi as $value)
                    <option value="{{ $value }}">{{ \App\Models\BookingKonsultasi::STATUS[$value] }}</option>
                  @endforeach
                </select>
              </div>
              @if($b->status === 'menunggu')
                <div class="field">
                  <label for="durasi-{{ $b->id }}">Alokasi waktu (menit)</label>
                  <input id="durasi-{{ $b->id }}" class="input-short" name="durasi_menit" type="number" min="15" max="240" value="{{ $b->durasi_menit }}" aria-describedby="durasi-hint-{{ $b->id }}">
                  <p class="field-hint" id="durasi-hint-{{ $b->id }}">Sistem memeriksa bentrok dengan jadwal yang sudah dikonfirmasi.</p>
                </div>
              @endif
              <div class="field">
                <label for="catatan-{{ $b->id }}">Catatan untuk klien</label>
                <textarea id="catatan-{{ $b->id }}" name="catatan_admin" maxlength="300" rows="2" aria-describedby="catatan-hint-{{ $b->id }}">{{ $b->catatan_admin }}</textarea>
                <p class="field-hint" id="catatan-hint-{{ $b->id }}">Isi alasan bila waktu tidak dapat dikonfirmasi.</p>
              </div>
              <button class="btn btn-sm">Simpan tanggapan</button>
            </form>
          </div>
        </details>
      @endif

      @if(in_array($b->status, ['menunggu', 'usulan_ulang'], true))
        <details class="fold">
          <summary>Tawarkan waktu lain</summary>
          <div class="fold-body">
            <form method="POST" action="{{ route('booking.usulan', $b) }}">
              @csrf @method('PUT')
              <div class="form-row">
                <div class="field">
                  <label for="tanggal-usulan-{{ $b->id }}">Tanggal pengganti</label>
                  <input id="tanggal-usulan-{{ $b->id }}" name="tanggal" type="date" min="{{ now('Asia/Jakarta')->toDateString() }}" required>
                </div>
                <div class="field">
                  <label for="jam-usulan-{{ $b->id }}">Waktu (WIB)</label>
                  <input id="jam-usulan-{{ $b->id }}" name="jam" type="time" required>
                </div>
              </div>
              <div class="field">
                <label for="alokasi-{{ $b->id }}">Alokasi waktu (menit)</label>
                <input id="alokasi-{{ $b->id }}" class="input-short" name="durasi_menit" type="number" min="15" max="240" value="{{ $b->durasi_menit }}" required>
              </div>
              <div class="field">
                <label for="alasan-{{ $b->id }}">Penjelasan untuk klien</label>
                <textarea id="alasan-{{ $b->id }}" name="catatan" required maxlength="300" rows="2" aria-describedby="alasan-hint-{{ $b->id }}"></textarea>
                <p class="field-hint" id="alasan-hint-{{ $b->id }}">Usulan tampil di akun klien. Hubungi klien bila perlu tindak lanjut.</p>
              </div>
              <button class="btn btn-soft btn-sm">Simpan usulan waktu</button>
            </form>
          </div>
        </details>
      @endif

      @if($b->riwayat_jadwal)
        <details class="fold">
          <summary>Riwayat jadwal <small>{{ count($b->riwayat_jadwal) }}</small></summary>
          <div class="fold-body">
            <ul class="audit-log">
              @foreach($b->riwayat_jadwal as $r)
                <li>
                  <strong>{{ $r['tindakan'] }}</strong>
                  <small>{{ $r['dicatat_at'] }} · sebelumnya {{ $r['tanggal_sebelumnya'] }}, {{ $r['jam_sebelumnya'] }} WIB</small>
                </li>
              @endforeach
            </ul>
          </div>
        </details>
      @endif
    </article>
  @empty
    <div class="empty-state">
      <h2>Belum ada jadwal dalam daftar ini</h2>
      <p>Coba status atau kata pencarian lain.</p>
    </div>
  @endforelse
</div>

@include('partials.pager', ['items' => $items])
@endsection
