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
