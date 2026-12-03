@if ($pages->hasPages())
    <nav class="pagination" aria-label="{{ $label }}のページ">
        @if ($pages->previousPageUrl())
            <a href="{{ $pages->previousPageUrl() }}" rel="prev">前のページ</a>
        @endif
        @if ($pages->nextPageUrl())
            <a href="{{ $pages->nextPageUrl() }}" rel="next">次のページ</a>
        @endif
    </nav>
@endif
