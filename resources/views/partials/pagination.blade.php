@if($paginator->hasPages())
    <nav class="pagination" aria-label="Halaman hasil">
        @if($paginator->onFirstPage())<span class="page-link disabled" aria-disabled="true">Sebelumnya</span>@else<a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>@endif
        @for($page = max(1, $paginator->currentPage() - 1); $page <= min($paginator->lastPage(), $paginator->currentPage() + 1); $page++)
            <a class="page-link {{ $page === $paginator->currentPage() ? 'active' : '' }}" href="{{ $paginator->url($page) }}" @if($page === $paginator->currentPage()) aria-current="page" @endif>{{ $page }}</a>
        @endfor
        @if($paginator->hasMorePages())<a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>@else<span class="page-link disabled" aria-disabled="true">Berikutnya</span>@endif
    </nav>
@endif
