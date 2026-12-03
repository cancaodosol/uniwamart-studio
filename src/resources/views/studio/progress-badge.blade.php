{{-- 進捗は 3 段階の控えめな色で示す：収録〜下書きはグレー、編集〜レビューは青、完了〜公開は緑。 --}}
@php
    $tone = match ($progress) {
        \App\Studio\ResourceProgress::Editing, \App\Studio\ResourceProgress::InReview, \App\Studio\ResourceProgress::ReviewOk => 'bg-blue-50 text-blue-700',
        \App\Studio\ResourceProgress::MaterialComplete, \App\Studio\ResourceProgress::Scheduled, \App\Studio\ResourceProgress::Published => 'bg-emerald-50 text-emerald-700',
        default => 'bg-gray-100 text-gray-700',
    };
@endphp
<span class="inline-block whitespace-nowrap rounded px-1.5 py-0.5 text-xs {{ $tone }}">{{ $progress->label() }}</span>
