{{--
  Ilustrasi bergerak untuk satu langkah alur pengurusan ($adegan 1–4).
  Tanpa JavaScript atau dengan "kurangi animasi", yang tampil adalah keadaan akhirnya.
  Waktu setiap unsur diatur dengan --t (jeda sejak adegan mulai diputar).
--}}
<div class="mg-stage" data-mg-stage aria-hidden="true">
  <svg viewBox="0 0 240 150" focusable="false">
  @switch($adegan)
    @case(1)
      {{-- Persyaratan: daftar periksa dicentang, kaca pembesar memindai --}}
      <g class="a-rise mg-lift">
        <path class="mg-paper" d="M66 14h82l22 22v100a4 4 0 0 1-4 4H66a4 4 0 0 1-4-4V18a4 4 0 0 1 4-4Z"/>
        <path class="mg-fold" d="M148 14v18a4 4 0 0 0 4 4h18"/>
        <rect class="mg-head a-fill" style="--t:.15s" x="74" y="24" width="50" height="6" rx="3"/>
        @foreach([[50, 58, .5], [72, 70, .9], [94, 50, 1.3], [116, 64, 1.7]] as [$y, $w, $t])
          <rect class="mg-box" x="74" y="{{ $y - 6 }}" width="12" height="12" rx="2.5"/>
          <rect class="mg-bar a-fill" style="--t:{{ $t - .3 }}s" x="94" y="{{ $y - 3 }}" width="{{ $w }}" height="6" rx="3"/>
          <path class="mg-check a-draw" style="--t:{{ $t }}s" pathLength="1" d="M76.5 {{ $y }}l3 3 5-6"/>
        @endforeach
      </g>
      <g class="a-scan" style="--t:.3s">
        <circle class="mg-lens" cx="164" cy="48" r="15"/>
        <path class="mg-ink" d="M175 59l13 13"/>
      </g>
      @break

    @case(2)
      {{-- Konsultasi: tanggal dipilih, jam berputar, jadwal terkonfirmasi --}}
      <g class="a-rise mg-lift">
        <rect class="mg-paper" x="34" y="20" width="124" height="112" rx="6"/>
        <path class="mg-cal-head" d="M34 26a6 6 0 0 1 6-6h112a6 6 0 0 1 6 6v14H34Z"/>
        <rect class="mg-pin" x="58" y="13" width="5" height="13" rx="2.5"/>
        <rect class="mg-pin" x="129" y="13" width="5" height="13" rx="2.5"/>
        @for($r = 0; $r < 4; $r++)
          @for($c = 0; $c < 4; $c++)
            <rect class="mg-cell" x="{{ 46 + $c * 27 }}" y="{{ 50 + $r * 19 }}" width="20" height="13" rx="2.5"/>
          @endfor
        @endfor
        <rect class="mg-cell-on a-pop" style="--t:.45s" x="100" y="69" width="20" height="13" rx="2.5"/>
      </g>
      <g class="a-pop" style="--t:.85s">
        <circle class="mg-paper" cx="180" cy="86" r="24"/>
        <circle class="mg-dot" cx="180" cy="86" r="2.5"/>
        <path class="mg-ink" d="M180 86V72"/>
        <path class="mg-ink mg-acc-s a-spin" style="--t:.95s" d="M180 86h12"/>
      </g>
      <g class="a-pop" style="--t:1.7s">
        <rect class="mg-chip" x="98" y="118" width="98" height="22" rx="11"/>
        <path class="mg-chip-check" d="M108 129l3.5 3.5 6-7"/>
        <text class="mg-chip-text" x="124" y="133">Terkonfirmasi</text>
      </g>
      @break

    @case(3)
      {{-- Dokumen: identitas masuk, akta terisi, ditandatangani, dicap --}}
      <g class="a-slide" style="--t:.05s">
        <rect class="mg-paper" x="14" y="74" width="62" height="40" rx="5"/>
        <circle class="mg-soft" cx="30" cy="90" r="8"/>
        <rect class="mg-bar" x="44" y="84" width="24" height="5" rx="2.5"/>
        <rect class="mg-bar" x="44" y="94" width="17" height="5" rx="2.5"/>
        <rect class="mg-bar" x="22" y="104" width="46" height="4" rx="2"/>
      </g>
      <g class="a-rise mg-lift" style="--t:.15s">
        <rect class="mg-paper" x="82" y="10" width="110" height="130" rx="4"/>
        <rect class="mg-head" x="113" y="22" width="48" height="5" rx="2.5"/>
        @foreach([[38, 86, .45], [48, 78, .6], [58, 86, .75], [68, 60, .9]] as [$y, $w, $t])
          <rect class="mg-bar a-fill" style="--t:{{ $t }}s" x="94" y="{{ $y }}" width="{{ $w }}" height="5" rx="2.5"/>
        @endforeach
        <path class="mg-line" d="M94 118h50"/>
        <path class="mg-sign a-draw" style="--t:1.1s" pathLength="1"
              d="M96 113c5-14 10-17 12-9s-3 13 3 7 8-16 13-9-1 11 5 7 6-7 11-4"/>
      </g>
      <circle class="mg-ripple a-ring" style="--t:1.95s" cx="164" cy="108" r="18"/>
      <g class="a-stamp" style="--t:1.7s">
        <circle class="mg-seal" cx="164" cy="108" r="18"/>
        <circle class="mg-seal-in" cx="164" cy="108" r="12.5"/>
        <path class="mg-seal-star" d="m164 101 2 4.6 5 .4-3.8 3.2 1.2 4.8-4.4-2.6-4.4 2.6 1.2-4.8-3.8-3.2 5-.4Z"/>
      </g>
      @break

    @case(4)
      {{-- Telusuri: nomor tanda terima, lalu tahap terisi sampai selesai --}}
      <g class="a-rise mg-lift">
        <path class="mg-paper" d="M30 16h180v52l-7.5 6-7.5-6-7.5 6-7.5-6-7.5 6-7.5-6-7.5 6-7.5-6-7.5 6-7.5-6-7.5 6-7.5-6-7.5 6-7.5-6-7.5 6-7.5-6-7.5 6-7.5-6-7.5 6-7.5-6-7.5 6-7.5-6-7.5 6-7.5-6-7.5 6L30 68Z"/>
        <text class="mg-label" x="44" y="35">TANDA TERIMA BERKAS</text>
        <text class="mg-num a-type" style="--t:.35s" x="44" y="56">No. 00012 / 2026</text>
      </g>
      <g class="a-rise" style="--t:.55s">
      <path class="mg-track" d="M44 112h152"/>
      <path class="mg-track-on a-draw a-slow" style="--t:.9s" pathLength="1" d="M44 112h152"/>
      @foreach([[44, 'Diterima', .9], [95, 'Diperiksa', 1.3], [145, 'Diproses', 1.75], [196, 'Selesai', 2.2]] as $i => [$x, $label, $t])
        <circle class="mg-node" cx="{{ $x }}" cy="112" r="7"/>
        <circle class="mg-node-on a-pop" style="--t:{{ $t }}s" cx="{{ $x }}" cy="112" r="7"/>
        <text class="mg-step {{ $loop->last ? 'is-last' : '' }}" x="{{ $x }}" y="134" text-anchor="middle">{{ $label }}</text>
      @endforeach
      <path class="mg-chip-check a-draw" style="--t:2.35s" pathLength="1" d="M192.5 112l2.5 2.5 4.5-5"/>
      <circle class="mg-ripple a-ring" style="--t:2.3s" cx="196" cy="112" r="7"/>
      </g>
      @break
  @endswitch
  </svg>
</div>
