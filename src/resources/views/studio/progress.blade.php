@if ($resource->kind->tracksProduction())
    @if ($resource->progress !== null)
        @include('studio.progress-badge', ['progress' => $resource->progress])
    @else
        <span class="text-xs text-gray-500">進捗未設定</span>
    @endif
    @if ($resource->waiting_for_recording)
        @include('studio.waiting-badge')
    @endif
@endif
