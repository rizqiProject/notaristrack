{{--
  Daftar dokumen pengurusan + formulir unggah.
  Dipakai oleh detail berkas kantor ($office = true) dan klien ($office = false).
--}}
<section id="{{ $sectionId ?? 'dokumen' }}" class="panel-box">
  <header class="box-head">
    <h2>Dokumen pengurusan</h2>
    <span class="reg">{{ $berkas->dokumen->count() }} unggahan</span>
  </header>

  @if($berkas->dokumen->isNotEmpty())
    <ul class="doc-list">
      @foreach($berkas->dokumen as $d)
        @php
          $nadaDok = match ($d->hasil_pemeriksaan) { 'perbaiki' => 'tunggu', 'diterima' => 'selesai', 'diganti' => 'netral', default => null };
        @endphp
        <li class="doc-item">
          <div class="doc-item-head">
            @include('partials.ui-icon',['name'=>'document'])
            <div>
              <strong>{{ $d->nama_asli }}</strong>
              <small>
                {{ number_format($d->ukuran / 1024, 0, ',', '.') }} KB ·
                {{ $d->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                @if($d->keterangan) · {{ $d->keterangan }} @endif
                @if($office) · {{ $d->untuk_klien ? 'Dibagikan kepada klien' : 'Internal kantor' }} @endif
              </small>
            </div>
            <span class="status-chip" @if($nadaDok) data-tone="{{ $nadaDok }}" @endif>{{ $d->labelPemeriksaan() }}</span>
          </div>

          @if($d->catatan_pemeriksaan)
            <p class="doc-item-note">{{ $d->catatan_pemeriksaan }}</p>
          @endif

          <div class="doc-item-actions">
            <a class="nx-text-link" href="{{ route('dokumen.unduh',$d) }}">Unduh @include('partials.ui-icon',['name'=>'arrow'])</a>
            @if($office && !$berkas->isSelesai())
              <form method="POST" action="{{ route('dokumen.hapus',$d) }}" data-confirm="Hapus unggahan dokumen ini?">
                @csrf @method('DELETE')
                <button class="nx-text-link link-danger">Hapus unggahan</button>
              </form>
            @endif
          </div>

          @if($office && !$berkas->isSelesai() && $d->hasil_pemeriksaan !== 'diganti')
            <details class="fold">
              <summary>Catat hasil pemeriksaan dokumen</summary>
              <div class="fold-body">
                <form method="POST" action="{{ route('dokumen.periksa',$d) }}">
                  @csrf @method('PUT')
                  <div class="field">
                    <label for="hasil-{{ $d->id }}">Hasil pemeriksaan administratif</label>
                    <select id="hasil-{{ $d->id }}" name="hasil" required>
                      <option value="diterima" @selected($d->hasil_pemeriksaan === 'diterima')>Sudah diperiksa</option>
                      <option value="perbaiki" @selected($d->hasil_pemeriksaan === 'perbaiki')>Perlu diperbaiki</option>
                    </select>
                  </div>
                  <div class="field">
                    <label for="catatan-dokumen-{{ $d->id }}">Catatan untuk klien</label>
                    <textarea id="catatan-dokumen-{{ $d->id }}" name="catatan" maxlength="500" rows="2">{{ $d->catatan_pemeriksaan }}</textarea>
                    <p class="field-hint">Jelaskan alasan jika dokumen perlu diperbaiki. Catatan mengikuti akses dokumen.</p>
                  </div>
                  <input type="hidden" name="untuk_klien" value="0">
                  <label class="check" style="margin-bottom:var(--sp-3)">
                    <input type="checkbox" name="untuk_klien" value="1" @checked($d->untuk_klien)> Bagikan dokumen dan catatan ini kepada klien
                  </label>
                  <div><button class="btn btn-soft btn-sm">Simpan pemeriksaan</button></div>
                </form>
              </div>
            </details>
          @endif
        </li>
      @endforeach
    </ul>
  @else
    <p class="empty-line">Belum ada unggahan dokumen untuk pengurusan ini.</p>
  @endif

  @unless($berkas->isSelesai())
    <form method="POST" action="{{ route($office ? 'dokumen.simpan' : 'klien.berkas.unggah',$berkas) }}" enctype="multipart/form-data" class="upload-box">
      @csrf
      <h3>Tambahkan dokumen</h3>
      <div class="field">
        <label for="dokumen-file">Pilih dokumen</label>
        <input id="dokumen-file" name="dokumen" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.zip" required aria-describedby="dokumen-help">
        <p class="field-hint" id="dokumen-help">PDF, foto (JPG/PNG/WEBP), dokumen Office (DOC/DOCX/XLS/XLSX), atau ZIP. Maksimal 20 MB per file. Unggahan akan diperiksa kantor.</p>
      </div>
      <div class="form-row">
        <div class="field">
          <label for="keterangan-dokumen">Keterangan (opsional)</label>
          <input id="keterangan-dokumen" name="keterangan" maxlength="150" value="{{ old('keterangan') }}" placeholder="Contoh: dokumen identitas direktur">
        </div>
        <div class="field">
          <label for="menggantikan-id">Menggantikan unggahan (opsional)</label>
          <select id="menggantikan-id" name="menggantikan_id" aria-describedby="menggantikan-help">
            <option value="">Dokumen tambahan</option>
            @foreach($berkas->dokumen->where('hasil_pemeriksaan','!=','diganti') as $lama)
              <option value="{{ $lama->id }}" @selected((string) old('menggantikan_id') === (string) $lama->id)>{{ $lama->nama_asli }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <p class="field-hint" id="menggantikan-help" style="margin-top:calc(var(--sp-2) * -1)">Pilih file sebelumnya jika Anda mengirim versi perbaikan. Riwayat unggahan lama tetap tersimpan.</p>
      @if($office)
        <input type="hidden" name="untuk_klien" value="0">
        <label class="check" style="margin:var(--sp-3) 0 4px">
          <input type="checkbox" name="untuk_klien" value="1" @checked(old('untuk_klien'))> Bagikan unggahan ini kepada klien
        </label>
        <p class="field-hint">Unggahan tanpa pilihan ini hanya dapat dibaca kantor.</p>
      @endif
      <button class="btn" style="margin-top:var(--sp-3)">@include('partials.ui-icon',['name'=>'upload']) Unggah dokumen</button>
    </form>
  @else
    <p class="field-hint" style="margin-top:var(--sp-4)">Pengurusan sudah selesai. Hubungi kantor bila ada dokumen yang perlu ditambahkan atau diperbaiki.</p>
  @endunless
</section>
