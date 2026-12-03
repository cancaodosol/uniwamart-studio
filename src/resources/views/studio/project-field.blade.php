<div>
    <label for="project_id" class="studio-label">プロジェクト</label>
    <select id="project_id" name="project_id" class="studio-input mt-1"
        @error('project_id') aria-invalid="true" aria-describedby="project_id-error" @enderror>
        <option value="">なし</option>
        @foreach ($projects as $option)
            <option value="{{ $option->id }}" @selected((string) $selected === (string) $option->id)>{{ $option->name }}</option>
        @endforeach
    </select>
    @error('project_id')
        <p class="studio-error" id="project_id-error" role="alert">{{ $message }}</p>
    @enderror
</div>
