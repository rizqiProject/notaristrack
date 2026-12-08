{{--
  Ilustrasi bergerak "berkas menjadi akta": lembar tersusun, isi tertulis,
  tanda tangan tergambar, lalu segel emas dibubuhkan dan dokumen pendukung
  tercentang. Diputar sekali saat terlihat dan diputar ulang saat disorot.
  Memakai kosakata gerak yang sama dengan partials/alur-gerak (kelas a-*, --t).
  Tanpa JavaScript atau dengan "kurangi animasi", yang tampil gambar akhirnya.
--}}
<div class="akta-gerak" data-mg-solo aria-hidden="true">
  <div class="mg-stage mg-besar" data-mg-stage>
    <svg viewBox="0 0 420 300" focusable="false">
      {{-- Tanda terima di kiri --}}
      <g class="a-slide" style="--t:.35s">
        <rect class="mg-paper" x="10" y="126" width="84" height="54" rx="6"/>
        <text class="mg-label" x="20" y="143">TANDA TERIMA</text>
        <text class="mg-num" x="20" y="162" style="font-size:11px">No. 00012</text>
        <rect class="mg-bar" x="20" y="169" width="40" height="3.5" rx="1.75"/>
      </g>
      <path class="mg-line a-draw" style="--t:.9s" pathLength="1" d="M96 153h12"/>

      {{-- Lembar di belakang --}}
      <g class="a-rise" style="--t:0s"><rect class="mg-paper" x="112" y="30" width="190" height="238" rx="6" transform="rotate(-7)"/></g>
      <g class="a-rise" style="--t:.12s"><rect class="mg-paper" x="112" y="28" width="190" height="238" rx="6" transform="rotate(4)"/></g>

      {{-- Lembar akta --}}
      <g class="a-rise mg-lift" style="--t:.25s">
        <rect class="mg-paper" x="112" y="24" width="190" height="240" rx="6"/>
        <circle class="mg-emas" cx="207" cy="52" r="13"/>
        <circle class="mg-emas" cx="207" cy="52" r="8.5" stroke-dasharray="2 2.2"/>
        <circle class="mg-segel" cx="207" cy="52" r="3"/>
        <rect class="mg-head a-fill" style="--t:.55s" x="167" y="76" width="80" height="6" rx="3"/>
        <rect class="mg-bar a-fill" style="--t:.65s" x="182" y="88" width="50" height="4" rx="2"/>
        @foreach([[108, 150], [120, 150], [132, 136], [144, 150], [156, 98]] as $i => [$y, $w])
          <rect class="mg-bar a-fill" style="--t:{{ .8 + $i * .11 }}s" x="132" y="{{ $y }}" width="{{ $w }}" height="5" rx="2.5"/>
        @endforeach
        <path class="mg-line" d="M132 200h82"/>
        <path class="mg-sign a-draw a-slow" style="--t:1.45s" pathLength="1"
              d="M134 194c6-17 12-21 14-10s-4 15 4 8 9-20 15-10-1 13 6 8 8-10 14-5 6 6 16 1"/>
        <rect class="mg-bar" x="132" y="208" width="58" height="4" rx="2"/>
        <rect class="mg-bar" x="132" y="218" width="38" height="4" rx="2"/>
      </g>

      {{-- Segel emas --}}
      <circle class="mg-ripple mg-ripple-emas a-ring" style="--t:3.15s" cx="258" cy="210" r="24"/>
      <g class="a-stamp" style="--t:2.9s">
        <path class="mg-pita" d="M247 226l-7 26 10-6 6 10 5-26Zm22 0 7 26-10-6-6 10-5-26Z"/>
        <circle class="mg-segel" cx="258" cy="210" r="23" stroke-dasharray="3.4 2.6"/>
        <circle class="mg-segel-garis" cx="258" cy="210" r="16.5"/>
        <path class="mg-segel-bintang" d="m258 199.500 3 7 7.500.600-5.700 4.900 1.800 7.300-6.600-4-6.600 4 1.800-7.300-5.700-4.900 7.500-.600Z"/>
      </g>
      <path class="mg-kilau a-pop" style="--t:3.3s" d="M292 182v10m-5-5h10"/>
      <path class="mg-kilau a-pop" style="--t:3.45s" d="M228 238v7m-3.500-3.500h7"/>

      {{-- Dokumen pendukung tercentang --}}
      @foreach([[62, 'KTP dan KK'], [104, 'Sertipikat'], [146, 'Bukti pajak']] as $i => [$y, $label])
        <g class="a-pop" style="--t:{{ 3.5 + $i * .28 }}s">
          <rect class="mg-paper" x="318" y="{{ $y }}" width="96" height="30" rx="15"/>
          <circle class="mg-chip" cx="334" cy="{{ $y + 15 }}" r="8.5"/>
          <path class="mg-chip-check a-draw" style="--t:{{ 3.7 + $i * .28 }}s" pathLength="1" d="M330 {{ $y + 15 }}l3 3 5.500-6.500"/>
          <text class="mg-chip-teks" x="348" y="{{ $y + 19 }}">{{ $label }}</text>
        </g>
      @endforeach
    </svg>
  </div>
</div>
