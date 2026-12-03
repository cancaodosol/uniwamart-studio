@extends('studio.layout')

@section('title', $resource->displayName())

@php
    $publicationHasErrors = $errors->has('planned_on') || $errors->has('published_on')
        || $errors->has('destinations') || $errors->has('destinations.*');
@endphp

@section('content')
    <div class="flex items-center gap-2 border-b border-gray-200 bg-white px-6 py-2 text-xs text-gray-500">
        <a href="{{ route('studio.resources.index') }}" class="hover:text-gray-900">すべての Resource</a>
        <span aria-hidden="true">/</span>
        <span>{{ $resource->kind->label() }} #{{ $resource->id }}</span>
    </div>

    <div class="flex flex-col lg:min-h-[calc(100vh-5.25rem)] lg:flex-row">
        {{-- 本文 --}}
        <div class="min-w-0 flex-1 space-y-7 px-6 py-6 lg:px-8">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="break-words text-xl font-semibold {{ $resource->name === null ? 'text-gray-400' : 'text-gray-900' }}">{{ $resource->name ?? '名前未設定' }}</h1>
                    <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500">
                        <p id="resource-reference">{{ $resource->kind->label() }} #{{ $resource->id }}</p>
                        @if ($resource->kind->tracksProduction())
                            <span aria-hidden="true">・</span>
                            <p id="current-progress" class="flex items-center gap-2">@include('studio.progress', ['resource' => $resource])</p>
                        @endif
                        @if ($resource->updated_at)
                            <span aria-hidden="true">・</span>
                            <p>最終更新 <time datetime="{{ $resource->updated_at->toIso8601String() }}">{{ $resource->updated_at->format('Y-m-d H:i') }}</time></p>
                        @endif
                    </div>
                </div>
                <a class="studio-button shrink-0" href="{{ route('studio.resources.edit', $resource) }}">編集</a>
            </div>

            @if ($resource->kind->urlLabel() !== null)
                <section>
                    <h2 class="studio-section-title">{{ $resource->kind->urlLabel() }}</h2>
                    @if ($resource->url === null)
                        <p class="text-gray-400">未登録</p>
                    @else
                        <a class="studio-link break-all" href="{{ $resource->url }}">{{ $resource->url }}</a>
                    @endif
                </section>
                @if ($resource->kind === \App\Studio\ResourceKind::Article)
                    <section>
                        <h2 class="studio-section-title">原稿 URL</h2>
                        @if ($resource->manuscript_url === null)
                            <p class="text-gray-400">未登録</p>
                        @else
                            <a class="studio-link break-all" id="manuscript-url" href="{{ $resource->manuscript_url }}">{{ $resource->manuscript_url }}</a>
                        @endif
                    </section>
                @endif
                @if ($resource->kind->hasSummary())
                    <section>
                        <h2 class="studio-section-title">概要文</h2>
                        <p class="whitespace-pre-wrap break-words leading-relaxed {{ $resource->summary === null ? 'text-gray-400' : '' }}">{{ $resource->summary ?? '未登録' }}</p>
                    </section>
                @endif
            @endif

            @if ($fileType = $resource->kind->fileType())
                <section id="files">
                    <h2 class="studio-section-title">保存した{{ $fileType->label() }} <span class="font-normal">{{ $resource->files->count() }}</span></h2>

                    @if ($resource->files->isEmpty())
                        <p class="studio-card px-3 py-4 text-center text-gray-400">保存した{{ $fileType->label() }}はありません。</p>
                    @elseif ($fileType === \App\Studio\ResourceFileType::Photo)
                        <ul class="grid grid-cols-[repeat(auto-fill,minmax(9rem,1fr))] gap-3" id="saved-files">
                            @foreach ($resource->files as $file)
                                @php($fileUrl = route('studio.resources.files.show', [$resource, $file->file_id]))
                                <li class="min-w-0">
                                    <a href="{{ $fileUrl }}" class="block overflow-hidden rounded-md border border-gray-200 bg-gray-100 hover:opacity-90">
                                        <img src="{{ $fileUrl }}" alt="{{ $file->original_name }}" loading="lazy" class="aspect-square w-full object-cover">
                                    </a>
                                    <p class="mt-1 truncate text-xs"><a class="text-gray-700 hover:text-blue-700" href="{{ $fileUrl }}">{{ $file->original_name }}</a></p>
                                    <p class="text-xs text-gray-400">{{ $file->humanSize() }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <ul class="studio-card divide-y divide-gray-100" id="saved-files">
                            @foreach ($resource->files as $file)
                                @php($fileUrl = route('studio.resources.files.show', [$resource, $file->file_id]))
                                <li class="flex flex-col gap-1 px-3 py-2 md:flex-row md:items-center md:gap-4">
                                    <p class="min-w-0 flex-1 truncate"><a class="text-gray-900 hover:text-blue-700" href="{{ $fileUrl }}">{{ $file->original_name }}</a> <span class="text-xs text-gray-400">{{ $file->humanSize() }}</span></p>
                                    <audio controls preload="metadata" src="{{ $fileUrl }}" class="h-8 w-full md:w-80"></audio>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <form method="post" action="{{ route('studio.resources.files.store', $resource) }}" enctype="multipart/form-data"
                        class="mt-3 rounded-md border border-dashed border-gray-300 bg-white p-3">
                        @csrf
                        <label for="files" class="studio-label">{{ $fileType->label() }}を追加</label>
                        <div class="mt-1 flex flex-col gap-2 sm:flex-row sm:items-center">
                            <input id="files" name="files[]" type="file" accept="{{ $fileType->accept() }}" multiple required
                                class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-1.5 file:text-sm file:text-gray-700 hover:file:bg-gray-200"
                                @if ($errors->has('files') || $errors->has('files.*')) aria-invalid="true" aria-describedby="files-error" @endif>
                            <button class="studio-button-primary shrink-0" type="submit">保存する</button>
                        </div>
                        <p class="studio-help">対応形式: {{ $fileType->description() }}。一度に送れるのは合計 128MB までです。保存済みのファイルはそのまま残ります。</p>
                        @if ($errors->has('files') || $errors->has('files.*'))
                            <div class="mt-2 rounded-md border border-red-200 bg-red-50 p-2 text-xs text-red-700" id="files-error" role="alert">
                                <p>ファイルは保存されませんでした。</p>
                                <ul class="mt-1 list-disc pl-4">
                                    @foreach (collect($errors->get('files'))->merge(collect($errors->get('files.*'))->flatten()) as $message)
                                        <li>{{ $message }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </form>
                </section>
            @endif

            @isset($materials)
                <section>
                    <h2 class="studio-section-title">紐付け済みの素材</h2>
                    @if ($materials->isEmpty())
                        <p class="studio-card px-3 py-4 text-center text-gray-400">表示する素材がありません。</p>
                    @else
                        <ul class="studio-card divide-y divide-gray-100" id="linked-materials">
                            @foreach ($materials as $material)
                                <li>
                                    <a href="{{ route('studio.resources.show', $material) }}" class="flex items-center gap-3 px-3 py-2 hover:bg-gray-50">
                                        <span class="w-10 shrink-0 text-xs text-gray-500">{{ $material->kind->label() }}</span>
                                        <span class="min-w-0 flex-1 truncate {{ $material->name === null ? 'text-gray-400' : 'text-gray-900' }}">{{ $material->name ?? '名前未設定' }}</span>
                                        <span class="text-xs text-gray-400">#{{ $material->id }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @include('studio.pagination', ['pages' => $materials, 'label' => '紐付け済みの素材'])
                </section>

                <section class="!mt-2">
                    <h2 class="sr-only">素材を追加</h2>
                    @if ($availableMaterials->isEmpty())
                        <p class="text-xs text-gray-400">追加できる素材の候補がありません。</p>
                    @else
                        <form method="post" action="{{ route('studio.resources.materials.store', $resource) }}" class="flex gap-2">
                            @csrf
                            <label for="material_id" class="sr-only">登録済みの素材</label>
                            <select id="material_id" name="material_id" required class="studio-input min-w-0 flex-1"
                                @error('material_id') aria-invalid="true" aria-describedby="material-error" @enderror>
                                <option value="">素材を選択…</option>
                                @foreach ($availableMaterials as $material)
                                    <option value="{{ $material->id }}" @selected(old('material_id') == $material->id)>{{ $material->displayName() }}</option>
                                @endforeach
                            </select>
                            <button class="studio-button shrink-0" type="submit">紐付ける</button>
                        </form>
                    @endif
                    @error('material_id')
                        <p class="studio-error" id="material-error" role="alert">{{ $message }}</p>
                    @enderror
                    @include('studio.pagination', ['pages' => $availableMaterials, 'label' => '素材の候補'])
                </section>
            @endisset

            <section id="assignments">
                <h2 class="studio-section-title">工程別の依頼先</h2>
                <div class="studio-card divide-y divide-gray-100">
                    @foreach ($stages as $stage)
                        @php($names = $resource->assignments->where('stage', $stage)->pluck('assignee'))
                        @php($isSubmitted = old('stage') === $stage->value)
                        @php($hasError = $isSubmitted && $errors->has('assignees'))
                        <details class="group px-3 py-2" @if ($hasError) open @endif>
                            <summary class="flex cursor-pointer list-none items-center gap-3 [&::-webkit-details-marker]:hidden">
                                <h3 class="w-20 shrink-0 font-normal text-gray-500">{{ $stage->label() }}</h3>
                                <span id="assignees-{{ $stage->value }}" class="min-w-0 flex-1 truncate {{ $names->isEmpty() ? 'text-gray-400' : '' }}">{{ $names->isEmpty() ? '未登録' : $names->implode('、') }}</span>
                                <span class="text-xs text-blue-700 group-open:opacity-100 sm:opacity-0 sm:group-hover:opacity-100">変更</span>
                            </summary>
                            <form method="post" action="{{ route('studio.resources.assignments.update', [$resource, $stage]) }}" class="mt-2 sm:pl-[5.75rem]">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="stage" value="{{ $stage->value }}">
                                <label for="assignees-{{ $stage->value }}-input" class="sr-only">{{ $stage->label() }}の依頼先</label>
                                <textarea id="assignees-{{ $stage->value }}-input" name="assignees" rows="2" class="studio-input"
                                    @if ($hasError) aria-invalid="true" aria-describedby="assignees-{{ $stage->value }}-error" @endif>{{ $isSubmitted ? old('assignees') : $names->implode("\n") }}</textarea>
                                @if ($hasError)
                                    <p class="studio-error" id="assignees-{{ $stage->value }}-error" role="alert">{{ $errors->first('assignees') }}</p>
                                @endif
                                <p class="studio-help">1 行に 1 件ずつ入力します。依頼先に登録しても Studio へのアクセス権は付与されません。</p>
                                <button class="studio-button-primary mt-2" type="submit">{{ $stage->label() }}の依頼先を保存する</button>
                            </form>
                        </details>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- 右の属性欄 --}}
        <aside class="w-full shrink-0 border-t border-gray-200 bg-white px-5 py-6 lg:w-80 lg:border-l lg:border-t-0">
            <dl class="space-y-4">
                <div class="grid grid-cols-[6rem_1fr] items-center gap-2">
                    <dt class="text-gray-500">種類</dt>
                    <dd>{{ $resource->kind->label() }}</dd>
                </div>

                <div class="grid grid-cols-[6rem_1fr] items-center gap-2">
                    <dt class="text-gray-500">プロジェクト</dt>
                    <dd class="min-w-0 truncate" id="resource-project">
                        @if ($resource->project)
                            <a class="studio-link" href="{{ route('studio.projects.show', $resource->project) }}">{{ $resource->project->name }}</a>
                        @else
                            <span class="text-gray-400">なし</span>
                        @endif
                    </dd>
                </div>

                @if ($resource->kind->tracksProduction())
                    <div class="grid grid-cols-[6rem_1fr] items-start gap-2" id="progress">
                        <dt class="pt-1.5 text-gray-500">進捗</dt>
                        <dd>
                            <form method="post" action="{{ route('studio.resources.progress.update', $resource) }}" class="flex gap-1">
                                @csrf
                                @method('PUT')
                                <div class="min-w-0 flex-1">
                                    @include('studio.progress-select', [
                                        'kind' => $resource->kind,
                                        'selected' => old('progress', $resource->progress?->value),
                                        'optional' => false,
                                        'label' => false,
                                    ])
                                </div>
                                <button class="studio-button shrink-0 self-start px-2" type="submit">保存</button>
                            </form>
                            <p class="studio-help">「公開予約済み」「公開済み」は、公開先で予約・公開を済ませてから記録してください。</p>
                        </dd>
                    </div>
                @endif

                @if ($resource->kind->canWaitForRecording())
                    <div class="grid grid-cols-[6rem_1fr] items-center gap-2">
                        <dt class="text-gray-500">収録待ち</dt>
                        <dd>
                            <form method="post" action="{{ route('studio.resources.recording-wait.update', $resource) }}" class="flex items-center justify-between gap-2">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="waiting" value="{{ $resource->waiting_for_recording ? '0' : '1' }}">
                                @if ($resource->waiting_for_recording)
                                    <span class="inline-flex items-center gap-1.5 text-amber-700"><span class="h-2 w-2 rounded-full bg-amber-500" aria-hidden="true"></span>設定中</span>
                                @else
                                    <span class="text-gray-400">なし</span>
                                @endif
                                <button class="text-xs text-blue-700 hover:underline" type="submit">{{ $resource->waiting_for_recording ? '収録待ちを解除する' : '収録待ちにする' }}</button>
                            </form>
                            @error('waiting')
                                <p class="studio-error" role="alert">{{ $message }}</p>
                            @enderror
                        </dd>
                    </div>
                @endif

                <div class="grid grid-cols-[6rem_1fr] items-center gap-2">
                    <dt class="text-gray-500">登録日</dt>
                    <dd class="tabular-nums">{{ $resource->created_at?->format('Y-m-d') ?? '—' }}</dd>
                </div>
            </dl>

            @if ($resource->kind->tracksProduction())
                @php($savedDestinations = $resource->destinations->keyBy(fn ($destination) => $destination->medium->value))
                <section class="mt-6 border-t border-gray-200 pt-5" id="publication">
                    <h2 class="studio-section-title mb-3">公開情報</h2>
                    <dl class="space-y-3">
                        <div class="grid grid-cols-[6rem_1fr] gap-2">
                            <dt class="text-gray-500">公開予定日</dt>
                            <dd id="planned-on" class="tabular-nums {{ $resource->planned_on ? '' : 'text-gray-400' }}">{{ $resource->planned_on?->format('Y-m-d') ?? '未登録' }}</dd>
                        </div>
                        <div class="grid grid-cols-[6rem_1fr] gap-2">
                            <dt class="text-gray-500">公開日</dt>
                            <dd id="published-on" class="tabular-nums {{ $resource->published_on ? '' : 'text-gray-400' }}">{{ $resource->published_on?->format('Y-m-d') ?? '未登録' }}</dd>
                        </div>
                        <div class="grid grid-cols-[6rem_1fr] gap-2">
                            <dt class="text-gray-500">公開先</dt>
                            <dd class="min-w-0">
                                @if ($resource->destinations->isEmpty())
                                    <span class="text-gray-400">未登録</span>
                                @else
                                    <ul class="space-y-1" id="destinations">
                                        @foreach ($resource->destinations as $destination)
                                            <li>
                                                {{ $destination->medium->label() }}
                                                @if ($destination->url !== null)
                                                    <a class="studio-link block truncate text-xs" href="{{ $destination->url }}">{{ $destination->url }}</a>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    <details class="group mt-4" @if ($publicationHasErrors) open @endif>
                        <summary class="cursor-pointer list-none text-xs text-blue-700 hover:underline [&::-webkit-details-marker]:hidden">
                            <span class="group-open:hidden">公開情報を編集</span><span class="hidden group-open:inline">編集を閉じる</span>
                        </summary>
                        <form method="post" action="{{ route('studio.resources.publication.update', $resource) }}" class="mt-2 space-y-3 rounded-md bg-gray-50 p-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="planned_on" class="studio-label">公開予定日</label>
                                <input id="planned_on" name="planned_on" type="date" class="studio-input mt-0.5"
                                    value="{{ old('planned_on', $resource->planned_on?->format('Y-m-d')) }}"
                                    @error('planned_on') aria-invalid="true" aria-describedby="planned_on-error" @enderror>
                                @error('planned_on')
                                    <p class="studio-error" id="planned_on-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="published_on" class="studio-label">公開日（実績）</label>
                                <input id="published_on" name="published_on" type="date" class="studio-input mt-0.5"
                                    value="{{ old('published_on', $resource->published_on?->format('Y-m-d')) }}"
                                    @error('published_on') aria-invalid="true" aria-describedby="published_on-error" @enderror>
                                @error('published_on')
                                    <p class="studio-error" id="published_on-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <fieldset class="space-y-1.5">
                                <legend class="studio-label">公開先と URL（任意）</legend>
                                @error('destinations')
                                    <p class="studio-error" role="alert">{{ $message }}</p>
                                @enderror
                                @foreach ($media as $medium)
                                    @php($saved = $savedDestinations->get($medium->value))
                                    <label class="flex items-center gap-2">
                                        <input type="checkbox" name="destinations[{{ $medium->value }}][selected]" value="1" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                            @checked(old("destinations.{$medium->value}.selected", $saved !== null))>
                                        {{ $medium->label() }}
                                    </label>
                                    <label for="destination-{{ $medium->value }}-url" class="sr-only">{{ $medium->label() }} の公開先 URL（任意）</label>
                                    <input id="destination-{{ $medium->value }}-url" name="destinations[{{ $medium->value }}][url]" type="url"
                                        placeholder="{{ $medium->label() }} の URL（任意）" class="studio-input py-1 text-xs"
                                        value="{{ old("destinations.{$medium->value}.url", $saved?->url) }}"
                                        @error("destinations.{$medium->value}.url") aria-invalid="true" aria-describedby="destination-{{ $medium->value }}-error" @enderror>
                                    @error("destinations.{$medium->value}.url")
                                        <p class="studio-error" id="destination-{{ $medium->value }}-error" role="alert">{{ $message }}</p>
                                    @enderror
                                @endforeach
                            </fieldset>
                            <p class="studio-help">予定日を保存しても進捗は変わりません。予約・公開は各公開先で行い、結果を進捗に記録してください。</p>
                            <button class="studio-button-primary" type="submit">公開情報を保存する</button>
                        </form>
                    </details>
                </section>
            @endif
        </aside>
    </div>
@endsection
