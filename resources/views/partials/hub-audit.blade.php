@php
  $before = $log->detail['before'] ?? [];
  $after = $log->detail['after'] ?? [];
  $labels = ['checklist'=>'Checklist dokumen','stages'=>'Tahapan kerja','status'=>'Kondisi','active_stage'=>'Tahap aktif','waiting_on'=>'Pihak yang ditunggu','waiting_since'=>'Mulai menunggu','assigned_to'=>'Penanggung jawab (ID akun)','next_action'=>'Tindakan berikutnya','follow_up_at'=>'Tanggal tindak lanjut','internal_note'=>'Catatan internal','berkas_id'=>'Berkas terkait (ID)','judul'=>'Judul','answers'=>'Data awal'];
@endphp
@foreach($after as $key => $value)
  @if(($before[$key] ?? null) != $value)
    <div class="audit-group">
      <h3>{{ $labels[$key] ?? $key }}</h3>
      @if(in_array($key, ['checklist','stages','answers']))
        @php
          $rows = $persiapan->snapshot['body'][['checklist'=>'documents','stages'=>'stages','answers'=>'questions'][$key]];
        @endphp
        @foreach($rows as $row)
          @php
            $oldValue = $before[$key][$row['id']] ?? null;
            $newValue = $value[$row['id']] ?? null;
          @endphp
          @if($oldValue != $newValue)
            <p><strong>{{ $row['label'] }}</strong></p>
            @if($key === 'answers')
              <p class="diff">Sebelum: {{ $oldValue ?: '—' }}<br>Sesudah: {{ $newValue ?: '—' }}</p>
            @elseif($key === 'checklist')
              <p class="diff">Sebelum: {{ ($oldValue['ready'] ?? '') === 'siap' ? 'Siap' : 'Belum siap' }} · {{ \App\Models\PersiapanLayanan::REVIEWS[$oldValue['review'] ?? 'belum'] }} · {{ $oldValue['note'] ?? '' }}<br>Sesudah: {{ ($newValue['ready'] ?? '') === 'siap' ? 'Siap' : 'Belum siap' }} · {{ \App\Models\PersiapanLayanan::REVIEWS[$newValue['review'] ?? 'belum'] }} · {{ $newValue['note'] ?? '' }}</p>
            @else
              <p class="diff">Sebelum: {{ \App\Models\PersiapanLayanan::STAGES[$oldValue['state'] ?? 'belum'] }} · {{ $oldValue['evidence'] ?? '' }}<br>Sesudah: {{ \App\Models\PersiapanLayanan::STAGES[$newValue['state'] ?? 'belum'] }} · {{ $newValue['evidence'] ?? '' }}</p>
            @endif
          @endif
        @endforeach
      @else
        @php
          $oldValue = $before[$key] ?? null; $newValue = $value;
          if ($key === 'status') { $oldValue = \App\Models\PersiapanLayanan::STATUSES[$oldValue] ?? $oldValue; $newValue = \App\Models\PersiapanLayanan::STATUSES[$newValue] ?? $newValue; }
          if ($key === 'waiting_on') { $oldValue = \App\Models\PersiapanLayanan::WAITING[$oldValue] ?? $oldValue; $newValue = \App\Models\PersiapanLayanan::WAITING[$newValue] ?? $newValue; }
          if ($key === 'active_stage') { foreach ($persiapan->snapshot['body']['stages'] as $stage) { if ($oldValue === $stage['id']) $oldValue = $stage['label']; if ($newValue === $stage['id']) $newValue = $stage['label']; } }
        @endphp
        <p class="diff">Sebelum: {{ $oldValue ?? '—' }}<br>Sesudah: {{ $newValue ?? '—' }}</p>
      @endif
    </div>
  @endif
@endforeach
