<article class="kb-panel booking-card">
  <div class="booking-card-top">
    <span class="reg">{{ $b->kode }}</span>
    @include('partials.badge-booking', ['status' => $b->status])
  </div>

  <h3>{{ $b->layanan?->nama ?? 'Konsultasi' }}</h3>

  <dl class="booking-when">
    <div>
      <dt>{{ in_array($b->status, ['dikonfirmasi', 'selesai'], true) ? 'Tanggal' : 'Tanggal diusulkan' }}</dt>
      <dd>{{ $b->tanggal->locale('id')->translatedFormat('j F Y') }}</dd>
    </div>
    <div>
      <dt>Waktu</dt>
      <dd>{{ substr($b->jam, 0, 5) }} WIB</dd>
    </div>
  </dl>

  @if($b->status === 'menunggu')
    <p class="kb-muted">Menunggu konfirmasi kantor. Tanggapan akan tampil di halaman ini.</p>
  @elseif($b->status === 'kedaluwarsa')
    <p class="kb-muted">Waktu yang diminta telah lewat sebelum jadwal dikonfirmasi. Ajukan waktu lain atau hubungi kantor.</p>
  @elseif($b->status === 'dikonfirmasi')
    <p class="kb-muted">Kantor telah mengonfirmasi jadwal ini. Siapkan dokumen dan pertanyaan yang ingin dibahas.</p>
  @endif

  @if($b->status === 'usulan_ulang')
    <div class="callout-warn">
      <strong>Kantor menawarkan waktu lain</strong>
      <p>{{ $b->usulan_tanggal?->locale('id')->translatedFormat('j F Y') }} · {{ substr($b->usulan_jam, 0, 5) }} WIB</p>
      <form method="POST" action="{{ route('klien.booking.setujui', $b) }}">
        @csrf @method('PUT')
        <input type="hidden" name="usulan_tanggal" value="{{ $b->usulan_tanggal?->toDateString() }}">
        <input type="hidden" name="usulan_jam" value="{{ substr($b->usulan_jam, 0, 5) }}">
        <button class="btn btn-sm">Setujui waktu ini</button>
      </form>
      <p style="margin-top:var(--sp-2)">Jika belum sesuai, hubungi kantor atau batalkan permintaan lalu ajukan waktu lain.</p>
    </div>
  @endif

  @if($b->catatan_admin)
    <p class="quote"><strong>Catatan kantor</strong>{{ $b->catatan_admin }}</p>
  @endif

  @if($b->catatan)
    <details class="fold">
      <summary>Catatan yang Anda kirim</summary>
      <div class="fold-body"><p>{{ $b->catatan }}</p></div>
    </details>
  @endif

  @php
    $bisaBukti = in_array($b->status, ['menunggu', 'dikonfirmasi', 'selesai'], true);
    $bisaBatal = in_array($b->status, ['menunggu', 'usulan_ulang', 'dikonfirmasi'], true);
  @endphp
  @if($bisaBukti || $bisaBatal || $b->status === 'kedaluwarsa')
    <div class="booking-actions">
      @if($bisaBukti)
        <a class="btn btn-soft btn-sm" href="{{ route('klien.booking.bukti', $b) }}" target="_blank" rel="noopener">Lihat bukti permintaan</a>
      @endif
      @if($b->status === 'kedaluwarsa')
        <a class="text-link" href="{{ route('klien.booking.create', ['layanan_id' => $b->layanan_id]) }}">Ajukan waktu lain @include('partials.ui-icon',['name'=>'arrow'])</a>
      @endif
      @if($bisaBatal)
        <form method="POST" action="{{ route('klien.booking.batal', $b) }}" data-confirm="Batalkan permintaan konsultasi ini?">
          @csrf @method('PUT')
          <button class="link-btn link-danger">Batalkan permintaan</button>
        </form>
      @endif
    </div>
  @endif
</article>
