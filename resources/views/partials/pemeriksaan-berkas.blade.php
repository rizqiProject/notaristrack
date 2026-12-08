{{--
  Bagian pemeriksaan internal Notaris/PPAT.
  Dipakai di ruang pemeriksaan Notaris dan di detail berkas (sebagai panel tab).
  Nama field, nilai, dan rute sama dengan versi sebelumnya.
--}}
<section id="pemeriksaan" class="decision" data-ux-panel>
  <header>
    <div>
      <p class="kicker">Pemeriksaan internal</p>
      <h2>Keputusan Notaris/PPAT</h2>
    </div>
    <span class="status-chip" data-tone="{{ $berkas->pemeriksaanBerlaku() ? 'selesai' : (in_array($berkas->status_pemeriksaan, ['menunggu', 'perlu_perbaikan'], true) ? 'tunggu' : 'netral') }}">
      {{ $berkas->labelPemeriksaan() }}
    </span>
  </header>

  <p class="meta">
    <span class="reg">Versi bahan {{ $berkas->versi_bahan }}</span>
    @if($berkas->diperiksa_at)
      · Diperiksa {{ $berkas->diperiksa_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB oleh {{ $berkas->pemeriksa?->name ?? 'Notaris/PPAT' }}
    @endif
  </p>

  @if($berkas->catatan_pemeriksaan)
    <div class="quote">
      <strong>Arahan pemeriksaan</strong>
      <p>{{ $berkas->catatan_pemeriksaan }}</p>
    </div>
  @endif

  @unless($berkas->perlu_pemeriksaan_notaris)
    <p class="field-hint">Berkas ini mengikuti alur sebelumnya. Ajukan pemeriksaan bila diperlukan untuk penugasan ini.</p>
  @endunless

  @if(!$berkas->isSelesai())
    @if($berkas->status_pemeriksaan === 'menunggu')
      @if(auth()->user()->isNotaris())
        @php($pengajuan = $berkas->pemeriksaan->firstWhere('tindakan', 'diajukan'))
        @if($pengajuan)
          <div class="quote">
            <strong>Ringkasan dari {{ $pengajuan->user?->name ?? 'kantor' }}</strong>
            <p>{{ $pengajuan->catatan }}</p>
          </div>
        @endif

        <form method="POST" action="{{ route('berkas.pemeriksaan.putuskan',$berkas) }}" data-nx-save>
          @csrf @method('PUT')
          <input type="hidden" name="versi_bahan" value="{{ $berkas->versi_bahan }}">

          <fieldset style="border:0;margin:0;padding:0">
            <legend class="sr-only">Hasil pemeriksaan</legend>
            <div class="choice">
              <label>
                <input type="radio" name="keputusan" value="disetujui" required @checked(old('keputusan') === 'disetujui')>
                <span><strong>Setujui</strong><small>Bahan dapat lanjut ke tahap berikutnya.</small></span>
              </label>
              <label>
                <input type="radio" name="keputusan" value="perbaiki" required @checked(old('keputusan') === 'perbaiki')>
                <span><strong>Minta perbaikan</strong><small>Staf melengkapi sesuai arahan.</small></span>
              </label>
            </div>
          </fieldset>

          <div class="field">
            <label for="catatan-pemeriksaan">Arahan dan hasil pemeriksaan</label>
            <textarea id="catatan-pemeriksaan" name="catatan" rows="4" required maxlength="2000">{{ old('catatan') }}</textarea>
            @error('catatan')<p class="field-error" role="alert">{{ $message }}</p>@enderror
          </div>
          <p class="field-hint">Keputusan ini mencatat pemeriksaan bahan dalam aplikasi. Pelaksanaan jabatan dan dokumen resmi mengikuti ketentuan yang berlaku.</p>
          <button class="btn">Simpan hasil pemeriksaan</button>
        </form>
      @else
        <p class="kb-muted">Bahan telah diajukan. Notaris/PPAT akan mencatat hasil pemeriksaan pada bagian ini.</p>
      @endif
    @elseif(!$berkas->pemeriksaanBerlaku())
      <form method="POST" action="{{ route('berkas.pemeriksaan.ajukan',$berkas) }}" data-nx-save>
        @csrf
        <input type="hidden" name="versi_bahan" value="{{ $berkas->versi_bahan }}">
        <div class="field">
          <label for="ringkasan-pengajuan">Ringkasan dan bahan yang perlu diperiksa</label>
          <textarea id="ringkasan-pengajuan" name="ringkasan" rows="3" required maxlength="2000"
                    placeholder="Jelaskan maksud pengurusan, bahan yang disiapkan, dan hal yang memerlukan arahan.">{{ old('ringkasan') }}</textarea>
          @error('ringkasan')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <label class="check" style="align-items:flex-start;margin-bottom:var(--sp-3)">
          <input type="checkbox" name="kelengkapan" value="1" required style="margin-top:3px">
          <span>Kelengkapan administratif telah diperiksa. Dokumen fisik yang diperlukan telah dicatat dalam ringkasan.</span>
        </label>
        @error('kelengkapan')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        <p class="field-hint">Selesaikan pemeriksaan unggahan dan daftar persiapan yang terhubung sebelum mengajukan bahan.</p>
        <button class="btn">Ajukan pemeriksaan</button>
      </form>
    @else
      <p class="kb-muted">Persetujuan berlaku untuk versi bahan ini. Lanjutkan pengurusan sesuai arahan Notaris/PPAT.</p>
    @endif
  @endif

  @if($berkas->pemeriksaan->isNotEmpty())
    <details>
      <summary>Riwayat pemeriksaan internal</summary>
      @foreach($berkas->pemeriksaan as $log)
        <div class="log-row">
          <strong>{{ $log->label() }}</strong>
          <small>{{ $log->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · {{ $log->user?->name ?? 'Kantor' }} · Versi {{ $log->versi_bahan }}</small>
          <p>{{ $log->catatan }}</p>
        </div>
      @endforeach
    </details>
  @endif
</section>
