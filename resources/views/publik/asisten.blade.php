@extends('layouts.publik')
@section('title', 'Asisten layanan')
@section('description', 'Tanyakan hal umum seputar layanan Kantor Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn., dan temukan layanan yang mungkin sesuai.')
@section('content')

@include('partials.page-head', [
  'judul' => 'Asisten layanan',
  'ket' => 'Tanyakan hal umum seputar layanan kantor, atau ceritakan kebutuhan Anda. Asisten membantu menemukan layanan yang mungkin sesuai.',
  'kicker' => 'Informasi umum',
  'induk' => 'Asisten',
])

<section class="section">
  <div class="wrap doc-layout">

    <div>
      <div class="callout-warn">
        <strong>Jangan menulis data pribadi</strong>
        <p>
          Informasi bersifat umum dan bukan nasihat hukum. Jangan menulis nama, nomor telepon, NIK,
          atau data pribadi lain di sini. Persyaratan pasti selalu dikonfirmasi oleh kantor.
        </p>
      </div>

      <form class="card" method="POST" action="{{ route('asisten.jawab') }}" style="margin-top:var(--sp-5)">
        @csrf
        <div class="field">
          <label for="pertanyaan">Pertanyaan atau kebutuhan Anda</label>
          <textarea id="pertanyaan" name="pertanyaan" rows="4" maxlength="300" required
                    aria-describedby="pertanyaan-hint @error('pertanyaan') pertanyaan-error @enderror"
                    placeholder="Contoh: dokumen apa saja untuk mendirikan PT?">{{ $pertanyaan ?? old('pertanyaan') }}</textarea>
          <p class="field-hint" id="pertanyaan-hint">Paling banyak 300 karakter.</p>
          @error('pertanyaan')<p class="field-error" id="pertanyaan-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <div class="field">
          <label for="layanan_id">Layanan <span class="field-hint" style="display:inline">(boleh dikosongkan)</span></label>
          <select id="layanan_id" name="layanan_id">
            <option value="">Belum tahu / tidak memilih</option>
            @foreach($layanans as $l)
              <option value="{{ $l->id }}" @selected((string) old('layanan_id', request('layanan_id')) === (string) $l->id)>{{ $l->nama }}</option>
            @endforeach
          </select>
          @error('layanan_id')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <button class="btn">Tanya asisten</button>
      </form>

      @if($hasil)
        <div class="doc-section" role="status" style="margin-top:var(--sp-5);border-bottom:0;padding-bottom:0">
          <header>
            <span class="reg">{{ $hasil['ai'] ? 'AI' : 'Otomatis' }}</span>
            <h2>Jawaban</h2>
          </header>
          <p class="prose">{{ $hasil['teks'] }}</p>
          <p class="note">
            {{ $hasil['ai'] ? 'Dijawab oleh asisten AI. Informasi umum, bukan nasihat hukum.' : 'Jawaban otomatis tanpa AI.' }}
          </p>
        </div>

        @if($hasil['saran']->isNotEmpty())
          <div class="section-block">
            <h2>Layanan yang mungkin sesuai</h2>
            <ul class="record-list">
              @foreach($hasil['saran'] as $s)
                @php
                  // Deskripsi bawaan data contoh tidak layak tampil ke pengunjung
                  $deskripsiSaran = \Illuminate\Support\Str::startsWith(\Illuminate\Support\Str::lower($s->deskripsi ?? ''), 'data contoh')
                      ? null : $s->deskripsi;
                @endphp
                <li class="record">
                  <div class="record-main">
                    <h2><a href="{{ route('publik.layanan.show', $s) }}">{{ $s->nama }}</a></h2>
                    @if($deskripsiSaran)<p>{{ \Illuminate\Support\Str::limit($deskripsiSaran, 140) }}</p>@endif
                  </div>
                  <div class="record-side">
                    <a class="text-link" href="{{ route('booking.mulai', ['layanan_id' => $s->id]) }}">Ajukan</a>
                  </div>
                </li>
              @endforeach
            </ul>
          </div>
        @endif
      @endif
    </div>

    <aside class="doc-aside" aria-label="Bantuan lain">
      <div class="aside-card aside-card-gelap">
        <h2>Ingin langsung dibantu kantor?</h2>
        <p>Buat janji konsultasi untuk membicarakan kebutuhan dan dokumen yang Anda miliki.</p>
        <a class="btn" href="{{ route('booking.mulai') }}">Buat janji konsultasi</a>
      </div>
      <a class="aside-link" href="{{ route('panduan.index') }}">
        <span><strong>Panduan persyaratan</strong><small>Daftar dokumen per jenis layanan</small></span>
        @include('partials.ui-icon',['name'=>'arrow'])
      </a>
      <a class="aside-link" href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">
        <span><strong>Tanya melalui WhatsApp</strong><small>{{ config('kantor.telepon') }}</small></span>
        @include('partials.ui-icon',['name'=>'arrow'])
      </a>
    </aside>

  </div>
</section>

@endsection
