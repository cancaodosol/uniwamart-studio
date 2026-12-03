@if ($resource->kind->tracksProduction())
    <span class="progress">{{ $resource->progress?->label() ?? '進捗未設定' }}</span>
    @if ($resource->waiting_for_recording)
        <span class="badge">収録待ち</span>
    @endif
@endif
