@if ($label ?? true)
    <label for="progress" class="studio-label">{{ $optional ? '現在の進捗（任意）' : '現在の進捗' }}</label>
@else
    <label for="progress" class="sr-only">進捗</label>
@endif
<select id="progress" name="progress" @unless ($optional) required @endunless class="studio-input {{ ($label ?? true) ? 'mt-1' : '' }}"
    @error('progress') aria-invalid="true" aria-describedby="progress-error" @enderror>
    <option value="">{{ $optional ? '未設定' : '進捗を選択' }}</option>
    @foreach ($kind->progressOptions() as $option)
        <option value="{{ $option->value }}" @selected($selected === $option->value)>{{ $option->label() }}</option>
    @endforeach
</select>
@error('progress')
    <p class="studio-error" id="progress-error" role="alert">{{ $message }}</p>
@enderror
