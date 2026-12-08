@extends('layouts.publik')
@section('title',$panduan->judul)
@section('description', \Illuminate\Support\Str::limit($panduan->ringkasan, 160))
@section('content')
@php
  $body = $panduan->body ?? [];
  $terms = \App\Support\IstilahPanduan::untuk($panduan);
  $umum = collect($body['documents'] ?? [])->where('conditional', false);
  $kondisi = collect($body['documents'] ?? [])->where('conditional', true);
  $aktif = (bool) $panduan->layanan?->aktif;
@endphp

@include('partials.page-head', [
  'judul' => $panduan->judul,
  'ket' => \Illuminate\Support\Str::limit($panduan->ringkasan, 190),
  'kicker' => $aktif ? 'Layanan kantor' : 'Informasi umum',
  'induk' => $panduan->groupLabel(),
  'indukUrl' => route('panduan.index'),
])

@unless($panduan->published)
  <div class="wrap" style="margin-top:var(--sp-5)">
    <div class="callout-warn">
      <strong>Pratinjau</strong>
      <p>Panduan ini belum ditampilkan kepada publik.</p>
    </div>
  </div>
@endunless

<section class="section">
  <div class="wrap doc-layout">

    <article>
      {{-- Ringkasan otomatis dari data panduan: jawaban singkat lebih dahulu --}}
      @php
        $tahap = $body['stages'] ?? [];
        $hasilUtama = $body['outputs'][0] ?? null;
      @endphp
      <section class="ringkas" aria-label="Ringkasan">
        <h2>Singkatnya</h2>
        <ul>
          <li>Siapkan {{ $umum->count() }} dokumen awal.@if($kondisi->isNotEmpty()) Ada {{ $kondisi->count() }} dokumen tambahan untuk keadaan tertentu.@endif</li>
          @if(!empty($tahap))
            <li>Pengurusan berjalan dalam {{ count($tahap) }} tahap. Tahap pertama: {{ \Illuminate\Support\Str::lcfirst($tahap[0]['label']) }}.</li>
          @endif
          @if($hasilUtama)
            <li>Hasil yang Anda terima: {{ \Illuminate\Support\Str::lcfirst($hasilUtama) }}.</li>
          @endif
        </ul>
      </section>

      <div class="guide-meta">
        <div>
          <span class="record-tag">{{ $umum->count() }} persyaratan awal</span>
          @if($kondisi->isNotEmpty())
            <span class="record-tag">· {{ $kondisi->count() }} tambahan sesuai kondisi</span>
          @endif
          <span class="record-tag">· Versi {{ $panduan->revision }}</span>
        </div>
      </div>

      <section class="doc-section" id="persyaratan">
        <header><span class="reg">01</span><h2>Dokumen yang perlu disiapkan</h2></header>
        <ul class="checklist">
          @foreach($umum as $doc)<li>{{ $doc['label'] }}</li>@endforeach
        </ul>
        @if($kondisi->isNotEmpty())
          <h3>Tambahan sesuai kondisi</h3>
          <ul class="checklist checklist-muted">
            @foreach($kondisi as $doc)<li>{{ $doc['label'] }}</li>@endforeach
          </ul>
        @endif
        <p class="note" style="margin-top:var(--sp-4)">Kelengkapan akhir mengikuti kondisi pengurusan dan pemeriksaan kantor.</p>
      </section>

      <section class="doc-section" aria-labelledby="guide-more">
        <header><span class="reg">02</span><h2 id="guide-more">Informasi pendukung</h2></header>

        <div class="accordion">
          <details>
            <summary>Tentang pengurusan ini</summary>
            @if($panduan->cakupan)<p>{{ $panduan->cakupan }}</p>@endif
            <p>{{ $panduan->ringkasan }}</p>
          </details>

          @if(!empty($body['notes']))
            <details>
              <summary>Hal yang perlu diperhatikan</summary>
              <ul class="accordion-list">
                @foreach($body['notes'] as $note)<li>{{ $note }}</li>@endforeach
              </ul>
            </details>
          @endif

          <details id="alur">
            <summary>Alur pengurusan</summary>
            <p>Urutan dan pihak yang terlibat mengikuti kondisi berkas.</p>
            <ol class="steps accordion-body">
              @foreach($body['stages'] ?? [] as $stage)
                <li>
                  <div>
                    <strong>{{ $stage['label'] }}</strong>
                    @if(!empty($stage['evidence']))<p>{{ $stage['evidence'] }}</p>@endif
                    @if(!empty($stage['actor']))<small>{{ $stage['actor'] }}</small>@endif
                  </div>
                </li>
              @endforeach
            </ol>
          </details>

          <details id="hasil">
            <summary>Hasil dan perkiraan pengurusan</summary>
            <ul class="accordion-list">
              @foreach($body['outputs'] ?? [] as $output)<li>{{ $output }}</li>@endforeach
            </ul>
            <p>Biaya dan perkiraan waktu dijelaskan kantor setelah kebutuhan dan dokumen diperiksa.</p>
          </details>

          @foreach($body['faq'] ?? [] as $item)
            <details>
              <summary>{{ $item['question'] }}</summary>
              <p>{{ $item['answer'] }}</p>
            </details>
          @endforeach

          @if($terms)
            <details id="istilah">
              <summary>Penjelasan istilah</summary>
              <dl class="data-list accordion-body">
                @foreach($terms as $term => $meaning)
                  <div><dt>{{ $term }}</dt><dd>{{ $meaning }}</dd></div>
                @endforeach
              </dl>
            </details>
          @endif

          <details id="sumber">
            <summary>Sumber dan pembaruan panduan</summary>
            <p>
              Rujukan ditinjau pada {{ $body['research_date'] ?? '-' }}. Versi {{ $panduan->revision }}.
              @if($panduan->reviewed_at)
                Diperiksa kantor pada {{ $panduan->reviewed_at->format('d/m/Y') }}.
              @else
                Konfirmasikan persyaratan kepada kantor sebelum pengurusan.
              @endif
            </p>
            @if(!empty($body['sources']))
              <ul class="accordion-list">
                @foreach($body['sources'] as $source)
                  <li><a class="text-link" href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">{{ $source['name'] }}</a></li>
                @endforeach
              </ul>
            @endif
          </details>
        </div>
      </section>

      @if(auth()->user()?->isKantor())
        <section class="doc-section">
          <header><span class="reg">Internal</span><h2>Panduan kerja kantor</h2></header>
          <div class="callout-warn">
            <strong>Pemeriksaan dan tindak lanjut</strong>
            <p>Hanya terlihat oleh staf dan Notaris/PPAT.</p>
          </div>
          <ul style="margin-top:var(--sp-4)">
            @foreach($body['internal_notes'] ?? [] as $note)<li>{{ $note }}</li>@endforeach
          </ul>
        </section>
      @endif

      @if($related->isNotEmpty())
        <section class="doc-section">
          <header><span class="reg">03</span><h2>Panduan terkait</h2></header>
          <ul class="link-list">
            @foreach($related as $other)
              <li><a href="{{ route('panduan.show', $other) }}">{{ $other->judul }} @include('partials.ui-icon',['name'=>'arrow'])</a></li>
            @endforeach
          </ul>
        </section>
      @endif
    </article>

    <aside class="doc-aside" aria-label="Langkah berikutnya">
      <div class="aside-card">
        <p class="kicker">Langkah berikutnya</p>
        <h2>Mulai persiapan Anda</h2>
        <p>Tandai dokumen yang sudah ada dan catat yang belum tersedia.</p>
        <a class="btn" href="{{ route('persiapan.create', $panduan) }}">Simpan persiapan</a>
        @if($aktif)
          <a class="btn btn-soft" href="{{ route('booking.mulai', ['layanan_id' => $panduan->layanan_id]) }}">Ajukan konsultasi</a>
        @else
          <p class="note" style="margin-top:var(--sp-3)">Ini informasi umum. Tanyakan kepada kantor apakah pengurusan dapat ditangani.</p>
        @endif
        <a class="btn btn-soft" href="{{ route('panduan.print', $panduan) }}">Cetak panduan</a>
      </div>

      <a class="aside-link" href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">
        <span><strong>Belum yakin? Tanya kantor</strong><small>{{ config('kantor.telepon') }}</small></span>
        @include('partials.ui-icon',['name'=>'arrow'])
      </a>
    </aside>

  </div>
</section>
@endsection
