<div>
    <label for="name" class="studio-label">名前</label>
    <input id="name" name="name" type="text" required maxlength="{{ \App\Studio\StudioProjectAggregate::NAME_MAX_LENGTH }}"
        value="{{ is_string($name) ? $name : '' }}" class="studio-input mt-1"
        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
    @error('name')
        <p class="studio-error" id="name-error" role="alert">{{ $message }}</p>
    @enderror
</div>
<div>
    <label for="summary" class="studio-label">概要（任意）</label>
    <textarea id="summary" name="summary" rows="6" class="studio-input mt-1"
        @error('summary') aria-invalid="true" aria-describedby="summary-error" @enderror>{{ is_string($summary) ? $summary : '' }}</textarea>
    @error('summary')
        <p class="studio-error" id="summary-error" role="alert">{{ $message }}</p>
    @enderror
</div>
