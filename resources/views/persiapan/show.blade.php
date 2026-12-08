@extends('layouts.app')
@section('title', 'Detail Persiapan')
@section('content')
@php
  $body = $persiapan->snapshot['body'];
  $nadaPersiapan = match ($persiapan->status) {
      'selesai' => 'selesai',
      'menunggu' => 'tunggu',
      default => null,
  };
@endphp

<div class="case">
  <a class="back-link" href="{{ route('persiapan.index') }}">@include('partials.ui-icon',['name'=>'back']) Persiapan dokumen</a>

  <header class="case-head">
    <div>
      <p class="kicker">{{ $persiapan->snapshot['judul'] }} · versi panduan {{ $persiapan->snapshot['revision'] }}</p>
      <h1>{{ $persiapan->judul }}</h1>
      <p>{{ $persiapan->owner?->name ?? 'Akun pemilik telah dihapus' }} · diperbarui {{ $persiapan->updated_at->format('d/m/Y H:i') }}</p>
    </div>
    <div class="app-head-actions">
      <a class="nx-text-link" href="{{ route('panduan.show',$persiapan->panduan) }}">Baca panduan</a>
      <a class="btn btn-soft btn-sm" href="{{ route('persiapan.print',$persiapan) }}">Cetak persiapan</a>
    </div>
  </header>

  @include('partials.hub-errors')

  <div class="case-now" @if($nadaPersiapan === 'tunggu') data-tone="tunggu" @endif>
    <div>
      <span class="status-chip" @if($nadaPersiapan) data-tone="{{ $nadaPersiapan }}" @endif>{{ \App\Models\PersiapanLayanan::STATUSES[$persiapan->status] }}</span>
      <strong>{{ $persiapan->activeLabel() }}</strong>
      <p>{{ $persiapan->next_action ?: 'Kantor belum mencatat tindakan berikutnya.' }}</p>
      <p class="waiting">
        Penanggung jawab: {{ $persiapan->assignee?->name ?? 'Belum ditentukan' }}
        @if($persiapan->waiting_on)
          · Menunggu {{ \App\Models\PersiapanLayanan::WAITING[$persiapan->waiting_on] }}
          @if($persiapan->waiting_since) sejak {{ $persiapan->waiting_since->format('d/m/Y') }} @endif
          @if($persiapan->follow_up_at) · tindak lanjut {{ $persiapan->follow_up_at->format('d/m/Y') }} @endif
        @endif
      </p>
    </div>
    <div class="prep-counts">
      <div><strong>{{ $persiapan->verifiedCount() }}/{{ count($persiapan->checklist) }}</strong><span>Dokumen diperiksa</span></div>
      <div><strong>{{ $persiapan->completedStageCount() }}/{{ count($persiapan->stages) }}</strong><span>Tahap diselesaikan</span></div>
    </div>
  </div>

  @if($persiapan->berkas || $persiapan->snapshot['revision'] !== $persiapan->panduan->revision)
    <div class="notes">
      @if($persiapan->berkas)
        <p class="note">
          Berkas terkait:
          <a class="reg" href="{{ route($staff ? 'berkas.show' : 'klien.berkas.show',$persiapan->berkas) }}">{{ $persiapan->berkas->kode }}</a>.
          Status pengurusan utama tercatat pada halaman berkas tersebut.
        </p>
      @endif
      @if($persiapan->snapshot['revision'] !== $persiapan->panduan->revision)
        <p class="note">Panduan memiliki versi yang lebih baru. Checklist ini tetap memakai versi saat formulir dibuat agar riwayat pemeriksaan dapat ditelusuri.</p>
      @endif
    </div>
  @endif

  {{-- DATA DAN DOKUMEN PERSIAPAN (diisi klien, dapat dibuka kantor) --}}
  <details class="fold fold-lg" @if(!$staff || old('_ux_panel') === 'prep-data' || old('_ux_panel') === 'prep-docs') open @endif>
    <summary><h2>Data dan dokumen persiapan</h2></summary>
    <div class="fold-body">
      <form method="POST" action="{{ route('persiapan.update',$persiapan) }}" data-ux-tabs data-nx-save data-ux-default="{{ old('_ux_panel','prep-data') }}">
        @csrf @method('PUT')
        <input type="hidden" name="lock_version" value="{{ $persiapan->lock_version }}">

        <nav class="tabs" data-ux-tablist aria-label="Data persiapan">
          <a href="#prep-data">Data awal</a>
          <a href="#prep-docs">Dokumen <span class="reg">{{ count($body['documents']) }}</span></a>
        </nav>

        <section id="prep-data" data-ux-panel>
          <div class="field">
            <label for="edit-title">Judul persiapan</label>
            <input id="edit-title" name="judul" value="{{ old('judul',$persiapan->judul) }}" required maxlength="180" @error('judul') aria-invalid="true" @enderror>
          </div>
          @foreach($body['questions'] as $question)
            <div class="field">
              <label for="edit-{{ $question['id'] }}">{{ $question['label'] }}</label>
              <textarea id="edit-{{ $question['id'] }}" name="answers[{{ $question['id'] }}]" rows="2" maxlength="2000">{{ old('answers.'.$question['id'], $persiapan->answers[$question['id']] ?? '') }}</textarea>
            </div>
          @endforeach
        </section>

        <section id="prep-docs" data-ux-panel>
          @foreach($body['documents'] as $doc)
            <div class="ready-row">
              <label for="edit-ready-{{ $doc['id'] }}">
                {{ $doc['label'] }}
                @if($doc['conditional'])<span class="tag-cond">Sesuai keadaan</span>@endif
                <small>
                  {{ \App\Models\PersiapanLayanan::REVIEWS[$persiapan->checklist[$doc['id']]['review']] }}
                  @if($persiapan->checklist[$doc['id']]['note']) · {{ $persiapan->checklist[$doc['id']]['note'] }} @endif
                </small>
              </label>
              <select id="edit-ready-{{ $doc['id'] }}" name="ready[{{ $doc['id'] }}]">
                <option value="belum">Belum siap</option>
                <option value="siap" @selected(old('ready.'.$doc['id'], $persiapan->checklist[$doc['id']]['ready']) === 'siap')>Siap diperiksa</option>
              </select>
            </div>
          @endforeach
        </section>

        <p class="field-hint" style="margin:var(--sp-4) 0">Perubahan ketersediaan dokumen memerlukan pemeriksaan ulang kantor. Untuk mengunggah berkas, gunakan bagian Dokumen pada berkas terkait.</p>
        <button class="btn">Simpan persiapan</button>
      </form>
    </div>
  </details>

  @if($staff)
    {{-- PEMERIKSAAN KANTOR --}}
    <form method="POST" action="{{ route('persiapan.review',$persiapan) }}" class="panel-box" style="margin-top:var(--sp-5)"
          data-ux-tabs data-nx-save data-ux-default="{{ old('_ux_panel','prep-review') }}">
      @csrf @method('PUT')
      <input type="hidden" name="lock_version" value="{{ $persiapan->lock_version }}">

      <nav class="tabs" data-ux-tablist aria-label="Pemeriksaan persiapan">
        <a href="#prep-review">Pemeriksaan dokumen</a>
        <a href="#prep-stages">Tahapan kerja</a>
        <a href="#prep-followup">Tindak lanjut</a>
      </nav>

      <section id="prep-review" data-ux-panel>
        <p class="field-hint" style="margin-top:0">Catat kesesuaian setelah memeriksa dokumen. Tambahkan alasan bila perlu diperbaiki atau tidak diperlukan.</p>
        @foreach($body['documents'] as $doc)
          <div class="review-row">
            <div>
              <h3><span class="num">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $doc['label'] }}</h3>
              <p>
                {{ $persiapan->checklist[$doc['id']]['ready'] === 'siap' ? 'Klien menandai siap' : 'Belum ditandai siap' }}
                @if($doc['conditional']) · Jika diperlukan pada pengurusan @endif
              </p>
            </div>
            <div class="field">
              <label for="review-{{ $doc['id'] }}">Hasil pemeriksaan {{ $loop->iteration }}</label>
              <select id="review-{{ $doc['id'] }}" name="checklist[{{ $doc['id'] }}][review]">
                @foreach(\App\Models\PersiapanLayanan::REVIEWS as $key => $label)
                  <option value="{{ $key }}" @selected(old('checklist.'.$doc['id'].'.review', $persiapan->checklist[$doc['id']]['review']) === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label for="note-{{ $doc['id'] }}">Catatan atau alasan {{ $loop->iteration }}</label>
              <textarea id="note-{{ $doc['id'] }}" rows="2" maxlength="1000" name="checklist[{{ $doc['id'] }}][note]">{{ old('checklist.'.$doc['id'].'.note', $persiapan->checklist[$doc['id']]['note']) }}</textarea>
            </div>
          </div>
        @endforeach
      </section>

      <section id="prep-stages" data-ux-panel>
        @foreach($body['stages'] as $stage)
          <div class="review-row">
            <div>
              <h3><span class="num">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $stage['label'] }}</h3>
              <p>{{ $stage['actor'] }} · Hasil: {{ $stage['evidence'] }}</p>
            </div>
            <div class="field">
              <label for="stage-{{ $stage['id'] }}">Kondisi tahap {{ $loop->iteration }}</label>
              <select id="stage-{{ $stage['id'] }}" name="stages[{{ $stage['id'] }}][state]">
                @foreach(\App\Models\PersiapanLayanan::STAGES as $key => $label)
                  <option value="{{ $key }}" @selected(old('stages.'.$stage['id'].'.state', $persiapan->stages[$stage['id']]['state']) === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label for="evidence-{{ $stage['id'] }}">Bukti hasil atau alasan {{ $loop->iteration }}</label>
              <textarea id="evidence-{{ $stage['id'] }}" rows="2" maxlength="1000" name="stages[{{ $stage['id'] }}][evidence]">{{ old('stages.'.$stage['id'].'.evidence', $persiapan->stages[$stage['id']]['evidence'] ?? '') }}</textarea>
            </div>
          </div>
        @endforeach
      </section>

      <section id="prep-followup" data-ux-panel>
        <p class="field-hint" style="margin-top:0">Kondisi, tahap aktif, pihak yang ditunggu, dan tindakan berikutnya dapat dibaca klien. Gunakan catatan internal untuk informasi khusus kantor.</p>
        <div class="field">
          <label for="assigned-to">Penanggung jawab kantor</label>
          <select id="assigned-to" name="assigned_to">
            <option value="">Belum ditentukan</option>
            @foreach($assignees as $person)
              <option value="{{ $person->id }}" @selected((string) old('assigned_to', $persiapan->assigned_to) === (string) $person->id)>{{ $person->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-row">
          <div class="field">
            <label for="case-status">Kondisi pekerjaan</label>
            <select id="case-status" name="status">
              @foreach(\App\Models\PersiapanLayanan::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected(old('status', $persiapan->status) === $key)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label for="active-stage">Tahap aktif</label>
            <select id="active-stage" name="active_stage">
              <option value="">Belum ditentukan</option>
              @foreach($body['stages'] as $stage)
                <option value="{{ $stage['id'] }}" @selected(old('active_stage', $persiapan->active_stage) === $stage['id'])>{{ $stage['label'] }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label for="waiting">Pihak yang ditunggu</label>
            <select id="waiting" name="waiting_on">
              <option value="">Tidak sedang menunggu</option>
              @foreach(\App\Models\PersiapanLayanan::WAITING as $key => $label)
                <option value="{{ $key }}" @selected(old('waiting_on', $persiapan->waiting_on) === $key)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label for="followup">Tanggal tindak lanjut</label>
            <input type="date" id="followup" name="follow_up_at" value="{{ old('follow_up_at', $persiapan->follow_up_at?->format('Y-m-d')) }}">
          </div>
        </div>
        <div class="field">
          <label for="next-action">Tindakan berikutnya <span style="font-weight:400;color:var(--ink-mute)">(terlihat oleh klien)</span></label>
          <textarea id="next-action" rows="3" name="next_action" maxlength="2000">{{ old('next_action', $persiapan->next_action) }}</textarea>
        </div>
        <div class="field">
          <label for="link-berkas">Berkas terkait</label>
          <select id="link-berkas" name="berkas_id">
            <option value="">Belum ditautkan</option>
            @foreach($records as $record)
              <option value="{{ $record->id }}" @selected((string) old('berkas_id', $persiapan->berkas_id) === (string) $record->id)>{{ $record->nomorTampil() }} — {{ $record->kode }}</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label for="internal-note">Catatan internal kantor</label>
          <textarea id="internal-note" name="internal_note" rows="3" maxlength="5000">{{ old('internal_note', $persiapan->internal_note) }}</textarea>
        </div>
      </section>

      <div class="form-foot">
        <p>Ketiga bagian disimpan bersamaan.</p>
        <button class="btn">Simpan pemeriksaan dan tahapan</button>
      </div>
    </form>

    <details class="fold fold-lg" style="margin-top:var(--sp-5)">
      <summary><h2>Riwayat perubahan</h2></summary>
      <div class="fold-body">
        <p class="field-hint" style="margin-top:0">30 perubahan terakhir. Sistem menyimpan nilai sebelum dan sesudah perubahan beserta pelakunya.</p>
        <ol class="audit-log">
          @foreach($logs as $log)
            <li>
              <strong>{{ $log->action }}</strong>
              <small>{{ $log->actor->name ?? 'Akun tidak tersedia' }} · {{ $log->created_at->format('d/m/Y H:i') }}</small>
              @if(isset($log->detail['after']))
                <details>
                  <summary>Lihat perubahan</summary>
                  @include('partials.hub-audit', ['log'=>$log])
                </details>
              @endif
            </li>
          @endforeach
        </ol>
      </div>
    </details>
  @else
    <details class="fold fold-lg" style="margin-top:var(--sp-4)">
      <summary><h2>Tahapan pengurusan</h2></summary>
      <div class="fold-body">
        <ol class="steps">
          @foreach($body['stages'] as $stage)
            <li>
              <div>
                <strong>{{ $stage['label'] }}</strong>
                <p>{{ \App\Models\PersiapanLayanan::STAGES[$persiapan->stages[$stage['id']]['state']] }}</p>
                @if($persiapan->stages[$stage['id']]['evidence'] ?? '')<small>{{ $persiapan->stages[$stage['id']]['evidence'] }}</small>@endif
              </div>
            </li>
          @endforeach
        </ol>
      </div>
    </details>
  @endif
</div>
@endsection
