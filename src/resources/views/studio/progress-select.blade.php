<label for="progress">{{ $optional ? '現在の進捗（任意）' : '現在の進捗' }}</label>
<select id="progress" name="progress" @unless ($optional) required @endunless
    @error('progress') aria-invalid="true" aria-describedby="progress-error" @enderror>
    <option value="">{{ $optional ? '未設定' : '進捗を選択' }}</option>
    @foreach ($kind->progressOptions() as $option)
        <option value="{{ $option->value }}" @selected($selected === $option->value)>{{ $option->label() }}</option>
    @endforeach
</select>
@error('progress')
    <p class="error" id="progress-error" role="alert">{{ $message }}</p>
@enderror
