<div>
    <label for="name" class="studio-label">名前</label>
    <input id="name" name="name" type="text" required maxlength="{{ \App\Studio\StudioResourceAggregate::NAME_MAX_LENGTH }}"
        value="{{ is_string($name) ? $name : '' }}" class="studio-input mt-1"
        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
    @error('name')
        <p class="studio-error" id="name-error" role="alert">{{ $message }}</p>
    @enderror
</div>
