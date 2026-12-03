@extends('studio.layout')

@section('title', $resource->kind->label().' #'.$resource->id)

@section('content')
    <section class="panel">
        <div class="row">
            <h1>{{ $resource->kind->label() }} #{{ $resource->id }}</h1>
            @if ($resource->kind->urlLabel() !== null)
                <a class="button" href="{{ route('studio.resources.edit', $resource) }}">編集する</a>
            @endif
        </div>
        @if ($resource->kind->urlLabel() !== null)
            <dl>
                <dt>{{ $resource->kind->urlLabel() }}</dt>
                <dd>
                    @if ($resource->url === null)
                        未登録
                    @else
                        <a href="{{ $resource->url }}">{{ $resource->url }}</a>
                    @endif
                </dd>
                @if ($resource->kind->hasSummary())
                    <dt>概要文</dt>
                    <dd class="summary">{{ $resource->summary ?? '未登録' }}</dd>
                @endif
            </dl>
        @endif
    </section>

    @if ($fileType = $resource->kind->fileType())
        <section class="panel" id="files">
            <h2>保存した{{ $fileType->label() }}</h2>

            @if ($resource->files->isEmpty())
                <p>保存した{{ $fileType->label() }}はありません。</p>
            @elseif ($fileType === \App\Studio\ResourceFileType::Photo)
                <ul class="photos" id="saved-files">
                    @foreach ($resource->files as $file)
                        @php($fileUrl = route('studio.resources.files.show', [$resource, $file->file_id]))
                        <li>
                            <a href="{{ $fileUrl }}"><img src="{{ $fileUrl }}" alt="{{ $file->original_name }}" loading="lazy"></a>
                            <p><a href="{{ $fileUrl }}">{{ $file->original_name }}</a>（{{ $file->humanSize() }}）</p>
                        </li>
                    @endforeach
                </ul>
            @else
                <ul class="records audios" id="saved-files">
                    @foreach ($resource->files as $file)
                        @php($fileUrl = route('studio.resources.files.show', [$resource, $file->file_id]))
                        <li>
                            <audio controls preload="metadata" src="{{ $fileUrl }}"></audio>
                            <p><a href="{{ $fileUrl }}">{{ $file->original_name }}</a>（{{ $file->humanSize() }}）</p>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form method="post" action="{{ route('studio.resources.files.store', $resource) }}" enctype="multipart/form-data">
                @csrf
                <label for="files">{{ $fileType->label() }}を追加</label>
                <input id="files" name="files[]" type="file" accept="{{ $fileType->accept() }}" multiple required
                    @if ($errors->has('files') || $errors->has('files.*')) aria-invalid="true" aria-describedby="files-error" @endif>
                <p class="muted">対応形式: {{ $fileType->description() }}。一度に送れるのは合計 128MB までです。保存済みのファイルはそのまま残ります。</p>
                @if ($errors->has('files') || $errors->has('files.*'))
                    <div class="error" id="files-error" role="alert">
                        <p>ファイルは保存されませんでした。</p>
                        <ul>
                            @foreach (collect($errors->get('files'))->merge(collect($errors->get('files.*'))->flatten()) as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <button class="button" type="submit">保存する</button>
            </form>
        </section>
    @endif

    @if ($resource->kind->tracksProduction())
        <section class="panel" id="progress">
            <h2>制作進捗</h2>
            <p id="current-progress">@include('studio.progress', ['resource' => $resource])</p>

            <form method="post" action="{{ route('studio.resources.progress.update', $resource) }}">
                @csrf
                @method('PUT')
                @include('studio.progress-select', [
                    'kind' => $resource->kind,
                    'selected' => old('progress', $resource->progress?->value),
                    'optional' => false,
                ])
                <p class="muted">「公開予約済み」「公開済み」は、公開先で予約を確定・公開を実施した後に記録してください。</p>
                <button class="button" type="submit">進捗を保存する</button>
            </form>

            @if ($resource->kind->canWaitForRecording())
                <form method="post" action="{{ route('studio.resources.recording-wait.update', $resource) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="waiting" value="{{ $resource->waiting_for_recording ? '0' : '1' }}">
                    <p>収録待ち: {{ $resource->waiting_for_recording ? '設定中' : 'なし' }}</p>
                    <button class="button" type="submit">{{ $resource->waiting_for_recording ? '収録待ちを解除する' : '収録待ちにする' }}</button>
                </form>
                @error('waiting')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            @endif
        </section>

        <section class="panel" id="publication">
            <h2>公開情報</h2>
            <dl>
                <dt>公開予定日</dt>
                <dd id="planned-on">{{ $resource->planned_on?->format('Y-m-d') ?? '未登録' }}</dd>
                <dt>公開日（実績）</dt>
                <dd id="published-on">{{ $resource->published_on?->format('Y-m-d') ?? '未登録' }}</dd>
                <dt>公開先</dt>
                <dd>
                    @if ($resource->destinations->isEmpty())
                        未登録
                    @else
                        <ul class="records" id="destinations">
                            @foreach ($resource->destinations as $destination)
                                <li>
                                    {{ $destination->medium->label() }}
                                    @if ($destination->url !== null)
                                        : <a href="{{ $destination->url }}">{{ $destination->url }}</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </dd>
            </dl>

            @php($savedDestinations = $resource->destinations->keyBy(fn ($destination) => $destination->medium->value))
            <form method="post" action="{{ route('studio.resources.publication.update', $resource) }}">
                @csrf
                @method('PUT')
                <label for="planned_on">公開予定日</label>
                <input id="planned_on" name="planned_on" type="date"
                    value="{{ old('planned_on', $resource->planned_on?->format('Y-m-d')) }}"
                    @error('planned_on') aria-invalid="true" aria-describedby="planned_on-error" @enderror>
                @error('planned_on')
                    <p class="error" id="planned_on-error" role="alert">{{ $message }}</p>
                @enderror

                <label for="published_on">公開日（実績）</label>
                <input id="published_on" name="published_on" type="date"
                    value="{{ old('published_on', $resource->published_on?->format('Y-m-d')) }}"
                    @error('published_on') aria-invalid="true" aria-describedby="published_on-error" @enderror>
                @error('published_on')
                    <p class="error" id="published_on-error" role="alert">{{ $message }}</p>
                @enderror

                <fieldset>
                    <legend>公開先</legend>
                    @error('destinations')
                        <p class="error" role="alert">{{ $message }}</p>
                    @enderror
                    @foreach ($media as $medium)
                        @php($saved = $savedDestinations->get($medium->value))
                        <label class="checkbox">
                            <input type="checkbox" name="destinations[{{ $medium->value }}][selected]" value="1"
                                @checked(old("destinations.{$medium->value}.selected", $saved !== null))>
                            {{ $medium->label() }}
                        </label>
                        <label for="destination-{{ $medium->value }}-url">{{ $medium->label() }} の公開先 URL（任意）</label>
                        <input id="destination-{{ $medium->value }}-url" name="destinations[{{ $medium->value }}][url]" type="url"
                            value="{{ old("destinations.{$medium->value}.url", $saved?->url) }}"
                            @error("destinations.{$medium->value}.url") aria-invalid="true" aria-describedby="destination-{{ $medium->value }}-error" @enderror>
                        @error("destinations.{$medium->value}.url")
                            <p class="error" id="destination-{{ $medium->value }}-error" role="alert">{{ $message }}</p>
                        @enderror
                    @endforeach
                </fieldset>
                <p class="muted">予定日を保存しても進捗は変わりません。予約・公開は各公開先で行い、結果を進捗に記録してください。</p>
                <button class="button" type="submit">公開情報を保存する</button>
            </form>
        </section>
    @endif

    <section class="panel" id="assignments">
        <h2>工程別の依頼先</h2>
        <p class="muted">依頼先は 1 行に 1 件ずつ入力します。依頼先に登録しても Studio へのアクセス権は付与されません。</p>
        @foreach ($stages as $stage)
            @php($names = $resource->assignments->where('stage', $stage)->pluck('assignee'))
            <div class="stage">
                <h3>{{ $stage->label() }}</h3>
                <p id="assignees-{{ $stage->value }}">{{ $names->isEmpty() ? '未登録' : $names->implode('、') }}</p>
                <form method="post" action="{{ route('studio.resources.assignments.update', [$resource, $stage]) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="stage" value="{{ $stage->value }}">
                    @php($isSubmitted = old('stage') === $stage->value)
                    <label for="assignees-{{ $stage->value }}-input">{{ $stage->label() }}の依頼先</label>
                    <textarea id="assignees-{{ $stage->value }}-input" name="assignees" rows="2"
                        @if ($isSubmitted && $errors->has('assignees')) aria-invalid="true" aria-describedby="assignees-{{ $stage->value }}-error" @endif>{{ $isSubmitted ? old('assignees') : $names->implode("\n") }}</textarea>
                    @if ($isSubmitted && $errors->has('assignees'))
                        <p class="error" id="assignees-{{ $stage->value }}-error" role="alert">{{ $errors->first('assignees') }}</p>
                    @endif
                    <button class="button" type="submit">{{ $stage->label() }}の依頼先を保存する</button>
                </form>
            </div>
        @endforeach
    </section>

    @isset($materials)
        <section class="panel">
            <h2>紐付け済みの素材</h2>
            @if ($materials->isEmpty())
                <p>表示する素材がありません。</p>
            @else
                <ul class="records" id="linked-materials">
                    @foreach ($materials as $material)
                        <li><a href="{{ route('studio.resources.show', $material) }}">{{ $material->kind->label() }} #{{ $material->id }}</a></li>
                    @endforeach
                </ul>
            @endif
            @include('studio.pagination', ['pages' => $materials, 'label' => '紐付け済みの素材'])
        </section>

        <section class="panel">
            <h2>素材を追加</h2>
            @error('material_id')
                <p class="error" id="material-error" role="alert">{{ $message }}</p>
            @enderror

            @if ($availableMaterials->isEmpty())
                <p>表示する候補がありません。</p>
            @else
                <form method="post" action="{{ route('studio.resources.materials.store', $resource) }}">
                    @csrf
                    <label for="material_id">登録済みの素材</label>
                    <select id="material_id" name="material_id" required
                        @error('material_id') aria-invalid="true" aria-describedby="material-error" @enderror>
                        <option value="">素材を選択</option>
                        @foreach ($availableMaterials as $material)
                            <option value="{{ $material->id }}" @selected(old('material_id') == $material->id)>{{ $material->kind->label() }} #{{ $material->id }}</option>
                        @endforeach
                    </select>
                    <button class="button" type="submit">紐付ける</button>
                </form>
            @endif
            @include('studio.pagination', ['pages' => $availableMaterials, 'label' => '素材の候補'])
        </section>
    @endisset
@endsection
