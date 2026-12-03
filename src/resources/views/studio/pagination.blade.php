@if ($pages->hasPages())
    <nav class="flex gap-4 px-6 py-3 text-sm" aria-label="{{ $label }}のページ">
        @if ($pages->previousPageUrl())
            <a class="studio-link" href="{{ $pages->previousPageUrl() }}" rel="prev">← 前のページ</a>
        @endif
        @if ($pages->nextPageUrl())
            <a class="studio-link" href="{{ $pages->nextPageUrl() }}" rel="next">次のページ →</a>
        @endif
    </nav>
@endif
