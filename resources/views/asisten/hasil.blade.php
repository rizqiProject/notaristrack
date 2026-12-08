{{-- Hasil asisten staf. Parameter: $hasil (teks, ai, galat). --}}
<div class="ai-result" role="status">
  <p class="ai-result-meta">
    {{ $hasil['ai'] ? 'Dibuat oleh AI. Periksa dulu sebelum dipakai.' : 'Teks otomatis tanpa AI (AI tidak tersedia: '.$hasil['galat'].').' }}
  </p>
  <div class="prose" style="font-size:14.5px;line-height:1.65">{{ $hasil['teks'] }}</div>
</div>
