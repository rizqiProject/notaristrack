@extends('layouts.publik')
@section('title','Tanya jawab')
@section('description','Pertanyaan umum mengenai dokumen, konsultasi, dan pengurusan berkas pada Kantor Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn.')
@section('content')

@include('partials.page-head', [
  'judul' => 'Tanya jawab',
  'ket' => 'Pertanyaan yang sering diajukan mengenai dokumen, konsultasi, dan pengurusan berkas.',
  'induk' => 'Tanya jawab',
])

<section class="section">
  <div class="wrap wrap-narrow">

    <div class="toolbar">
      <form class="toolbar-search" role="search" onsubmit="event.preventDefault()">
        <label class="sr-only" for="faq-cari">Cari pertanyaan</label>
        <input id="faq-cari" type="search" placeholder="Cari pertanyaan" autocomplete="off">
      </form>
      <button type="button" class="text-link" id="faq-semua" aria-expanded="false">Buka semua</button>
    </div>

    <p class="count" id="faq-info" aria-live="polite">{{ count($faqs) }} pertanyaan</p>

    <div class="accordion" data-reveal>
      @foreach($faqs as $faq)
        <details data-t="{{ \Illuminate\Support\Str::lower($faq['tanya'].' '.$faq['jawab']) }}">
          <summary>{{ $faq['tanya'] }}</summary>
          <p>{{ $faq['jawab'] }}</p>
        </details>
      @endforeach
    </div>

    <div id="faq-kosong" class="empty-state" hidden>
      <h2>Pertanyaan tidak ditemukan</h2>
      <p>Coba kata kunci lain, atau hubungi kantor secara langsung.</p>
    </div>

    <p class="section-foot">
      Belum menemukan jawaban?
      <a class="text-link" href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">Hubungi kantor</a>
    </p>

  </div>
</section>

@push('scripts')
<script>
(() => {
  const q = document.getElementById('faq-cari');
  const all = document.getElementById('faq-semua');
  const info = document.getElementById('faq-info');
  const kosong = document.getElementById('faq-kosong');
  const items = [...document.querySelectorAll('details[data-t]')];

  const saring = () => {
    const k = q.value.trim().toLowerCase();
    let n = 0;
    items.forEach(d => {
      const ok = !k || d.dataset.t.includes(k);
      d.hidden = !ok;
      if (ok) n++;
    });
    info.textContent = n + ' pertanyaan' + (k ? ' untuk "' + q.value.trim() + '"' : '');
    kosong.hidden = n > 0;
  };

  q.addEventListener('input', saring);

  all.addEventListener('click', () => {
    const buka = all.getAttribute('aria-expanded') !== 'true';
    items.forEach(d => { if (!d.hidden) d.open = buka; });
    all.setAttribute('aria-expanded', buka);
    all.textContent = buka ? 'Tutup semua' : 'Buka semua';
  });
})();
</script>
@endpush

@endsection
