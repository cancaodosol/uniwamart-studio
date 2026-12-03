@if ($kind->urlLabel() !== null)
    <label for="url">{{ $kind->urlLabel() }}</label>
    <input id="url" name="url" type="url" value="{{ is_string($url) ? $url : '' }}"
        @error('url') aria-invalid="true" aria-describedby="url-error" @enderror>
@endif
@error('url')
    <p class="error" id="url-error" role="alert">{{ $message }}</p>
@enderror

@if ($kind->hasSummary())
    <label for="summary">概要文</label>
    <textarea id="summary" name="summary" rows="6"
        @error('summary') aria-invalid="true" aria-describedby="summary-error" @enderror>{{ is_string($summary) ? $summary : '' }}</textarea>
@endif
@error('summary')
    <p class="error" id="summary-error" role="alert">{{ $message }}</p>
@enderror
