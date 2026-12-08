@php($jamKantor = \App\Support\JamKantor::data())
<section class="hours" aria-label="Jam layanan kantor">
  <p class="hours-status {{ $jamKantor['status']['buka'] ? 'is-open' : '' }}">
    <span class="hours-dot" aria-hidden="true"></span>
    <strong>{{ $jamKantor['status']['label'] }}</strong>
    <span>{{ $jamKantor['status']['ket'] }}</span>
  </p>
  <ul class="hours-week">
    @foreach($jamKantor['minggu'] as $h)
      <li @if($h['hari_ini']) aria-current="date" @endif>
        <span>{{ $h['nama'] }}@if($h['hari_ini'])<small>Hari ini</small>@endif</span>
        <span class="{{ $h['jam'] ? '' : 'is-closed' }}">{{ $h['jam'] ? $h['jam'].' WIB' : 'Tutup' }}</span>
      </li>
    @endforeach
  </ul>
  @if($jamKantor['libur'])
    <div class="hours-off">
      <p class="kicker">Kantor tutup</p>
      <ul>
        @foreach($jamKantor['libur'] as $t)<li>@include('partials.ui-icon',['name'=>'calendar']){{ $t }}</li>@endforeach
      </ul>
    </div>
  @endif
  <p class="hours-note">Kunjungan tatap muka dilakukan sesuai jadwal konsultasi yang telah dikonfirmasi kantor.</p>
</section>
