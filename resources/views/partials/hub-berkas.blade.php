@if(\Illuminate\Support\Facades\Route::has('persiapan.index') && \Illuminate\Support\Facades\Schema::hasTable('persiapan_layanans'))
@php
  $hubPersiapan = \App\Models\PersiapanLayanan::visibleTo(auth()->user())->where('berkas_id', $berkas->id)->latest('updated_at')->get();
  $hubGuide = \App\Models\PanduanLayanan::published()->where('layanan_id', $berkas->layanan_id)->first();
@endphp
<section id="persiapan" class="panel-box">
  <header class="box-head">
    <h2>Daftar persiapan</h2>
    <a class="nx-text-link" style="margin-left:auto" href="{{ route('persiapan.index') }}">Lihat semua</a>
  </header>

  @if($hubPersiapan->isNotEmpty())
    <ul class="work-list">
      @foreach($hubPersiapan as $prep)
        <li>
          <a class="work-row" href="{{ route('persiapan.show',$prep) }}">
            <span>
              <strong>{{ $prep->judul }}</strong>
              <small>{{ $prep->verifiedCount() }} dari {{ count($prep->checklist) }} dokumen diperiksa · {{ \App\Models\PersiapanLayanan::STATUSES[$prep->status] }}</small>
            </span>
            <span class="work-go">Buka @include('partials.ui-icon',['name'=>'arrow'])</span>
          </a>
        </li>
      @endforeach
    </ul>
  @else
    <p class="empty-line">Belum ada daftar persiapan yang dihubungkan dengan berkas ini.</p>
  @endif

  <p style="margin:var(--sp-4) 0 0">
    @if($hubGuide)
      <a class="nx-text-link" href="{{ route('persiapan.create',['panduan'=>$hubGuide,'berkas_id'=>$berkas->id]) }}">Buat daftar persiapan {{ $hubGuide->judul }} @include('partials.ui-icon',['name'=>'arrow'])</a>
    @else
      <a class="nx-text-link" href="{{ route('panduan.index') }}">Pilih panduan yang sesuai @include('partials.ui-icon',['name'=>'arrow'])</a>
    @endif
  </p>
</section>
@endif
