@foreach (['notaris' => 'Notaris', 'ppat' => 'PPAT', 'notaris_ppat' => 'Notaris / PPAT — layanan bersama', '' => 'Belum ditentukan'] as $nilai => $label)
  @php($kelompokPilihan = $layanans->filter(fn ($layanan) => ($layanan->bidang?->value ?? '') === $nilai))
  @if ($kelompokPilihan->isNotEmpty())
    <optgroup label="{{ $label }}">
      @foreach ($kelompokPilihan as $l)
        <option value="{{ $l->id }}" @selected((string) ($dipilih ?? '') === (string) $l->id)>{{ $l->nama }}@if ($tampilkanEstimasi ?? false) ({{ $l->estimasi_hari }} hari)@endif</option>
      @endforeach
    </optgroup>
  @endif
@endforeach
