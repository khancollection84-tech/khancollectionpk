@if ($paginator->hasPages())
  <nav class="mt-6 flex items-center justify-between gap-3 text-xs" aria-label="Pagination">
    @if ($paginator->onFirstPage())
      <span class="adm-btn adm-btn-sm opacity-30">← Prev</span>
    @else
      <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="adm-btn adm-btn-sm">← Prev</a>
    @endif

    <span class="text-mute">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }} · {{ number_format($paginator->total()) }} total</span>

    @if ($paginator->hasMorePages())
      <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="adm-btn adm-btn-sm">Next →</a>
    @else
      <span class="adm-btn adm-btn-sm opacity-30">Next →</span>
    @endif
  </nav>
@endif
