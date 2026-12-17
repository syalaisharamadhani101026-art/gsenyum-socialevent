@props(['paginator'])
@if($paginator->hasPages())
<nav class="pagination" aria-label="Halaman daftar">
    @if($paginator->previousPageUrl())<a class="button outline small" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>@endif
    <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
    @if($paginator->nextPageUrl())<a class="button outline small" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>@endif
</nav>
@endif
