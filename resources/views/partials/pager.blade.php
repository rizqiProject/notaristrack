@if(isset($items) && is_object($items) && method_exists($items,'hasPages') && $items->hasPages())
<nav class="pager" aria-label="Navigasi halaman"><span>Halaman <strong>{{ $items->currentPage() }}</strong> dari {{ $items->lastPage() }}</span><div>
@if($items->onFirstPage())<span aria-disabled="true">&larr; Sebelumnya</span>@else<a href="{{ $items->previousPageUrl() }}" rel="prev">&larr; Sebelumnya</a>@endif
@if($items->hasMorePages())<a href="{{ $items->nextPageUrl() }}" rel="next">Berikutnya &rarr;</a>@else<span aria-disabled="true">Berikutnya &rarr;</span>@endif
</div></nav>
@endif
