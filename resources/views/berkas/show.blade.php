@extends('layouts.app')
@section('title','Detail pengurusan')
@section('content')
@php
  $office = true;
  $posisi = \App\Support\StatusPelacakan::posisi($berkas->status, $berkas->posisi_berkas);
@endphp

<div class="case">
  <a class="back-link" href="{{ route('berkas.index') }}">@include('partials.ui-icon',['name'=>'back']) Daftar berkas</a>

  <header class="case-head">
    <div>
      <p class="kicker">No. {{ $berkas->nomorTampil() }}</p>
      <h1>{{ $berkas->layanan?->nama ?? 'Pengurusan dokumen' }}</h1>
      <p>Klien: <strong>{{ $berkas->klien?->name ?? 'Klien tidak tersedia' }}</strong> · dicatat {{ $berkas->created_at->timezone('Asia/Jakarta')->format('d/m/Y') }}</p>
    </div>
    <div class="case-chips">
      @include('partials.badge-status',['status'=>$berkas->status])
      @if($berkas->isTerlambat())<span class="status-chip" data-tone="bahaya">Melewati perkiraan</span>@endif
    </div>
  </header>

  @include('partials.studio-errors')

  <div class="case-now" @if($berkas->status === \App\Enums\StatusBerkas::MenungguKlien) data-tone="tunggu" @endif>
    <div>
      <small>Posisi saat ini</small>
      <strong>{{ $posisi }}</strong>
      <p>{{ \App\Support\LangkahPortal::berkas($berkas, auth()->user()) }}</p>
    </div>
  </div>

  <div data-ux-tabs data-ux-default="{{ old('_ux_panel','ringkasan') }}">
    <nav class="tabs" data-ux-tablist aria-label="Bagian pengurusan">
      <a href="#ringkasan">Ringkasan</a>
      <a href="#dokumen">Dokumen <span class="reg">{{ $berkas->dokumen->count() }}</span></a>
      <a href="#pemeriksaan">Pemeriksaan</a>
      <a href="#riwayat">Riwayat <span class="reg">{{ $riwayat->count() }}</span></a>
    </nav>

    <div class="case-layout">
      <div>
        {{-- RINGKASAN: tindakan staf --}}
        <section id="ringkasan" class="panel-box" data-ux-panel>
          <header class="box-head"><h2>{{ $posisi }}</h2></header>
          <p>{{ \App\Support\StatusPelacakan::penjelasan($berkas->status) }}</p>

          @if(!$berkas->isSelesai() || auth()->user()->isNotaris())
            <div class="form-block">
              <h2>Perbarui pengurusan</h2>
              <form method="POST" action="{{ route('berkas.status',$berkas) }}" data-nx-save>
                @csrf @method('PUT')
                <input type="hidden" name="versi_bahan" value="{{ $berkas->versi_bahan }}">
                <div class="field">
                  <label for="status-baru">Tahap pengurusan</label>
                  <select id="status-baru" name="status" required>
                    @foreach($statuses as $s)
                      <option value="{{ $s->value }}" @selected(old('status', $berkas->status->value) === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="field">
                  <label for="catatan-status">Catatan pembaruan</label>
                  <textarea id="catatan-status" name="catatan" rows="3" maxlength="1000" aria-describedby="catatan-status-help">{{ old('catatan') }}</textarea>
                  <p class="field-hint" id="catatan-status-help">Jelaskan dokumen yang kurang saat menunggu klien. Untuk penyerahan, catat penerima dan keterangannya.</p>
                </div>
                <label class="check" style="margin-bottom:6px">
                  <input type="checkbox" name="tampil_ke_klien" value="1" @checked(old('status') ? old('tampil_ke_klien') : true)> Bagikan catatan kepada klien
                </label>
                <p class="field-hint">Catatan internal tetap berada di kantor. Pembukaan kembali pengurusan yang selesai memerlukan Notaris/PPAT dan alasan.</p>
                <button class="btn" style="margin-top:var(--sp-3)">Simpan pembaruan</button>
              </form>
            </div>
          @endif

          <details class="fold" style="margin-top:var(--sp-5)">
            <summary>Informasi dan penanggung jawab <small>Penanggung jawab, perkiraan, posisi, BPN</small></summary>
            <div class="fold-body">
              <form method="POST" action="{{ route('berkas.info',$berkas) }}" data-nx-save>
                @csrf @method('PUT')
                <div class="form-row">
                  <div class="field">
                    <label for="staf-id">Penanggung jawab</label>
                    <select id="staf-id" name="staf_id">
                      <option value="">Belum ditetapkan</option>
                      @foreach($stafs as $s)
                        <option value="{{ $s->id }}" @selected((string) old('staf_id', $berkas->staf_id) === (string) $s->id)>{{ $s->name }} · {{ $s->label_peran }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="field">
                    <label for="target-selesai">Perkiraan selesai (opsional)</label>
                    <input id="target-selesai" type="date" name="target_selesai" value="{{ old('target_selesai', $berkas->target_selesai?->toDateString()) }}">
                  </div>
                </div>
                <div class="form-row">
                  <div class="field">
                    <label for="posisi-berkas">Pihak atau lokasi pengurusan</label>
                    <select id="posisi-berkas" name="posisi_berkas" aria-describedby="posisi-help">
                      <option value="">Mengikuti tahap pengurusan</option>
                      @foreach(\App\Support\StatusPelacakan::POSISI as $key => $label)
                        <option value="{{ $key }}" @selected(old('posisi_berkas', $berkas->posisi_berkas) === $key)>{{ $label }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="field">
                    <label for="nomor-bpn">Nomor berkas BPN (opsional)</label>
                    <input id="nomor-bpn" name="nomor_berkas_bpn" value="{{ old('nomor_berkas_bpn', $berkas->nomor_berkas_bpn) }}" maxlength="50">
                  </div>
                </div>
                <p class="field-hint" id="posisi-help" style="margin:calc(var(--sp-2) * -1) 0 var(--sp-4)">Posisi dan perkiraan dapat muncul pada ringkasan pelacakan. Posisi kembali mengikuti tahap jika tahap pengurusan diubah.</p>
                <div class="field">
                  <label for="catatan-internal">Catatan internal kantor</label>
                  <textarea id="catatan-internal" name="catatan_internal" maxlength="2000" rows="3">{{ old('catatan_internal', $berkas->catatan_internal) }}</textarea>
                </div>
                <button class="btn btn-soft">Simpan informasi</button>
              </form>
            </div>
          </details>

          @if(auth()->user()->isNotaris())
            <details class="fold fold-danger">
              <summary>Penghapusan berkas</summary>
              <div class="fold-body">
                <p class="field-hint" style="margin-top:0">Berkas, riwayat, dan dokumen akan dihapus permanen. Ketik kode <strong class="reg" style="color:var(--ink)">{{ $berkas->kode }}</strong> untuk konfirmasi.</p>
                <form method="POST" action="{{ route('berkas.hapus',$berkas) }}" data-confirm="Hapus berkas dan seluruh dokumennya secara permanen?">
                  @csrf @method('DELETE')
                  <div class="field">
                    <label for="konfirmasi-hapus">Kode konfirmasi</label>
                    <input id="konfirmasi-hapus" name="konfirmasi" autocomplete="off" required>
                  </div>
                  <button class="btn btn-danger">Hapus permanen</button>
                </form>
              </div>
            </details>
          @endif
        </section>

        {{-- DOKUMEN --}}
        <div id="dokumen" class="kb-stack" data-ux-panel>
          @include('partials.dokumen-pengurusan',['sectionId'=>'unggahan-berkas'])
          @include('partials.hub-berkas')
        </div>

        {{-- PEMERIKSAAN --}}
        @include('partials.pemeriksaan-berkas')

        {{-- RIWAYAT --}}
        <section id="riwayat" class="panel-box" data-ux-panel>
          <header class="box-head"><h2>Riwayat pengurusan</h2></header>
          <ol class="history">
            @forelse($riwayat as $r)
              <li>
                <strong>{{ $r->status->label() }}</strong>
                <small>{{ $r->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · {{ $r->user?->name ?? 'Kantor' }} · {{ $r->tampil_ke_klien ? 'Dibagikan kepada klien' : 'Catatan internal' }}</small>
                @if($r->catatan)<p>{{ $r->catatan }}</p>@endif
              </li>
            @empty
              <li><p>Belum ada riwayat yang tercatat.</p></li>
            @endforelse
          </ol>
        </section>
      </div>

      <aside class="case-aside" aria-label="Data berkas">
        <div class="aside-card">
          <h2>Data berkas</h2>
          <dl class="data-list">
            <div><dt>Penanggung jawab</dt><dd>{{ $berkas->staf?->name ?? 'Belum ditetapkan' }}</dd></div>
            <div><dt>Perkiraan selesai</dt><dd>{{ $berkas->target_selesai?->format('d/m/Y') ?? 'Belum ditetapkan' }}</dd></div>
            <div><dt>Pemeriksaan Notaris/PPAT</dt><dd>{{ $berkas->perlu_pemeriksaan_notaris ? $berkas->labelPemeriksaan() : 'Mengikuti alur sebelumnya' }}</dd></div>
            @if($berkas->nomor_berkas_bpn)
              <div><dt>Nomor berkas BPN</dt><dd class="reg" style="color:var(--ink)">{{ $berkas->nomor_berkas_bpn }}</dd></div>
            @endif
            <div><dt>Pembaruan terakhir</dt><dd>{{ $berkas->updated_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</dd></div>
          </dl>
        </div>
        @if($berkas->klien)
          <div class="aside-card">
            <h2>Klien</h2>
            <dl class="data-list">
              <div><dt>Nama</dt><dd>{{ $berkas->klien->name }}</dd></div>
              @if($berkas->klien->email)<div><dt>Surel</dt><dd style="overflow-wrap:anywhere">{{ $berkas->klien->email }}</dd></div>@endif
              @if($berkas->klien->no_telp)<div><dt>Telepon</dt><dd>{{ $berkas->klien->no_telp }}</dd></div>@endif
            </dl>
          </div>
        @endif
      </aside>
    </div>
  </div>
</div>
@endsection
