@if ($kind->urlLabel() !== null)
    <div>
        <label for="url" class="studio-label">{{ $kind->urlLabel() }}</label>
        <input id="url" name="url" type="url" value="{{ is_string($url) ? $url : '' }}" class="studio-input mt-1"
            @error('url') aria-invalid="true" aria-describedby="url-error" @enderror>
        @error('url')
            <p class="studio-error" id="url-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
@else
    @error('url')
        <p class="studio-error" id="url-error" role="alert">{{ $message }}</p>
    @enderror
@endif

@if ($kind === \App\Studio\ResourceKind::Article)
    <div>
        <label for="manuscript_url" class="studio-label">原稿 URL</label>
        <input id="manuscript_url" name="manuscript_url" type="url" value="{{ is_string($manuscriptUrl ?? null) ? $manuscriptUrl : '' }}" class="studio-input mt-1"
            placeholder="https://docs.google.com/document/d/..."
            @error('manuscript_url') aria-invalid="true" aria-describedby="manuscript_url-error" @enderror>
        <p class="studio-help">Google ドキュメントなど、原稿の置き場所の URL を入力します。</p>
        @error('manuscript_url')
            <p class="studio-error" id="manuscript_url-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
@endif

@if ($kind->hasSummary())
    <div>
        <label for="summary" class="studio-label">概要文</label>
        <textarea id="summary" name="summary" rows="8" class="studio-input mt-1"
            @error('summary') aria-invalid="true" aria-describedby="summary-error" @enderror>{{ is_string($summary) ? $summary : '' }}</textarea>
        @error('summary')
            <p class="studio-error" id="summary-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
@else
    @error('summary')
        <p class="studio-error" id="summary-error" role="alert">{{ $message }}</p>
    @enderror
@endif
