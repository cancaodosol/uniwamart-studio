<label for="name">名前</label>
<input id="name" name="name" type="text" required maxlength="{{ \App\Studio\StudioResourceAggregate::NAME_MAX_LENGTH }}"
    value="{{ is_string($name) ? $name : '' }}"
    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
@error('name')
    <p class="error" id="name-error" role="alert">{{ $message }}</p>
@enderror
