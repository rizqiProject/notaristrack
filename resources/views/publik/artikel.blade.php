@extends('layouts.publik')
@section('title','Artikel dan informasi')
@section('description','Bacaan tentang badan usaha, dokumen, dan pertanahan untuk membantu persiapan pengurusan di Kantor Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn.')
@section('content')

@include('partials.page-head', [
  'judul' => 'Artikel dan informasi',
  'ket' => 'Penjelasan tentang badan usaha, dokumen, dan pertanahan untuk membantu persiapan pengurusan.',
  'kicker' => 'Bacaan untuk klien',
  'induk' => 'Artikel',
])

<section class="section">
  <div class="wrap">

    @if($items->isNotEmpty())
      <p class="count">{{ $items->total() }} artikel</p>
    @endif

    <ul class="record-list" data-reveal>
      @forelse($items as $item)
        <li class="record">
          <div class="record-main">
            <h2><a href="{{ route('publik.artikel.show', $item->slug) }}">{{ $item->judul }}</a></h2>
            <p>{{ $item->ringkasan ?: \Illuminate\Support\Str::limit(strip_tags($item->isi), 180) }}</p>
          </div>
          <div class="record-side">
            @if($item->diterbitkan_at)
              <time class="record-tag" datetime="{{ $item->diterbitkan_at->toDateString() }}">
                {{ $item->diterbitkan_at->locale('id')->translatedFormat('j M Y') }}
              </time>
            @endif
            <a class="text-link" href="{{ route('publik.artikel.show', $item->slug) }}" aria-label="Baca artikel {{ $item->judul }}">Baca</a>
          </div>
        </li>
      @empty
        <li class="empty-state">
          <h2>Belum ada artikel yang diterbitkan</h2>
          <p>Anda dapat mempelajari dokumen dan tahapan melalui panduan pengurusan.</p>
          <a class="btn btn-soft" href="{{ route('panduan.index') }}">Buka panduan</a>
        </li>
      @endforelse
    </ul>

    @include('partials.pager', ['items' => $items])

    <p class="section-foot">
      Bingung harus mulai dari mana?
      <a class="text-link" href="{{ route('booking.mulai') }}">Ajukan konsultasi</a>
      atau
      <a class="text-link" href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">tanya lewat WhatsApp</a>.
    </p>

  </div>
</section>

@endsection
