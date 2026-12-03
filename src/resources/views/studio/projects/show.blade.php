@extends('studio.layout')

@section('title', $project->name)

@php
    // 編集フォームの送信で入力エラーになったコメント。投稿フォームのエラーと区別する。
    $editing = old('editing');
@endphp

@section('content')
    <div class="flex items-center gap-2 border-b border-gray-200 bg-white px-6 py-2 text-xs text-gray-500">
        <a href="{{ route('studio.projects.index') }}" class="hover:text-gray-900">プロジェクト</a>
        <span aria-hidden="true">/</span>
        <span>#{{ $project->id }}</span>
    </div>

    <div class="flex flex-col lg:min-h-[calc(100vh-5.25rem)] lg:flex-row">
        {{-- 本文 --}}
        <div class="min-w-0 flex-1 space-y-7 px-6 py-6 lg:px-8">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="break-words text-xl font-semibold text-gray-900">{{ $project->name }}</h1>
                    <p class="mt-1 text-xs text-gray-500" id="project-reference">プロジェクト #{{ $project->id }}</p>
                </div>
                <a class="studio-button shrink-0" href="{{ route('studio.projects.edit', $project) }}">編集</a>
            </div>

            <section>
                <h2 class="studio-section-title">概要</h2>
                <p id="project-summary" class="whitespace-pre-wrap break-words leading-relaxed {{ $project->summary === null ? 'text-gray-400' : '' }}">{{ $project->summary ?? '未登録' }}</p>
            </section>

            <section>
                <div class="mb-2 flex items-center justify-between gap-2">
                    <h2 class="studio-section-title mb-0">所属している Resource <span class="font-normal">{{ $resources->count() }}</span></h2>
                    <a class="studio-link text-xs" href="{{ route('studio.resources.create', ['project' => $project->id]) }}">＋ このプロジェクトに Resource を登録</a>
                </div>
                @if ($resources->isEmpty())
                    <p class="studio-card px-3 py-4 text-center text-gray-400">所属している Resource はありません。</p>
                @else
                    <ul class="studio-card divide-y divide-gray-100" id="project-resources">
                        @foreach ($resources as $resource)
                            <li>
                                <a href="{{ route('studio.resources.show', $resource) }}" class="flex items-center gap-3 px-3 py-2 hover:bg-gray-50">
                                    <span class="w-10 shrink-0 text-xs text-gray-500">{{ $resource->kind->label() }}</span>
                                    <span class="min-w-0 flex-1 truncate {{ $resource->name === null ? 'text-gray-400' : 'text-gray-900' }}">{{ $resource->name ?? '名前未設定' }}</span>
                                    @if ($resource->progress)
                                        @include('studio.progress-badge', ['progress' => $resource->progress])
                                    @endif
                                    <span class="text-xs text-gray-400">#{{ $resource->id }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section id="comments">
                <h2 class="studio-section-title">コメント <span class="font-normal">{{ $comments->count() }}</span></h2>
                @error('comment')
                    <p class="studio-error mb-2" role="alert">{{ $message }}</p>
                @enderror

                @if ($comments->isEmpty())
                    <p class="studio-card px-3 py-4 text-center text-gray-400">コメントはまだありません。</p>
                @else
                    <ol class="space-y-3" id="project-comments">
                        @foreach ($comments as $comment)
                            @php($hasError = (string) $editing === (string) $comment->id && $errors->has('body'))
                            <li class="studio-card px-4 py-3" id="comment-{{ $comment->id }}">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-gray-200 font-semibold text-gray-700" aria-hidden="true">{{ mb_substr($comment->author?->name ?? '?', 0, 1) }}</span>
                                    <span class="comment-author font-medium text-gray-900">{{ $comment->author?->name ?? '退会したユーザー' }}</span>
                                    <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->format('Y-m-d H:i') }}</time>
                                    @if ($comment->edited_at)
                                        <span class="comment-edited" title="{{ $comment->editor?->name ?? '退会したユーザー' }} が編集">（編集済み {{ $comment->edited_at->format('Y-m-d H:i') }}）</span>
                                    @endif
                                </div>
                                <p class="comment-body mt-2 whitespace-pre-wrap break-words leading-relaxed">{{ $comment->body }}</p>

                                <div class="mt-2 flex items-start gap-3">
                                    <details class="group flex-1" @if ($hasError) open @endif>
                                        <summary class="inline cursor-pointer list-none text-xs text-blue-700 hover:underline [&::-webkit-details-marker]:hidden">編集</summary>
                                        <form method="post" action="{{ route('studio.projects.comments.update', [$project, $comment]) }}" class="mt-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="editing" value="{{ $comment->id }}">
                                            <label for="comment-{{ $comment->id }}-body" class="sr-only">コメントの本文</label>
                                            <textarea id="comment-{{ $comment->id }}-body" name="body" rows="3" class="studio-input"
                                                maxlength="{{ \App\Studio\StudioProjectAggregate::COMMENT_MAX_LENGTH }}"
                                                @if ($hasError) aria-invalid="true" aria-describedby="comment-{{ $comment->id }}-error" @endif>{{ $hasError ? old('body') : $comment->body }}</textarea>
                                            @if ($hasError)
                                                <p class="studio-error" id="comment-{{ $comment->id }}-error" role="alert">{{ $errors->first('body') }}</p>
                                            @endif
                                            <button class="studio-button-primary mt-2" type="submit">保存する</button>
                                        </form>
                                    </details>
                                    <form method="post" action="{{ route('studio.projects.comments.destroy', [$project, $comment]) }}"
                                        onsubmit="return confirm('このコメントを削除しますか？')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-xs text-gray-500 hover:text-red-600 hover:underline" type="submit">削除</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif

                @php($postError = $editing === null && $errors->has('body'))
                <form method="post" action="{{ route('studio.projects.comments.store', $project) }}" class="mt-4">
                    @csrf
                    <label for="comment-body" class="studio-label">コメントを書く</label>
                    <textarea id="comment-body" name="body" rows="3" class="studio-input mt-1" placeholder="経緯や決まったことを残しておきましょう"
                        maxlength="{{ \App\Studio\StudioProjectAggregate::COMMENT_MAX_LENGTH }}"
                        @if ($postError) aria-invalid="true" aria-describedby="comment-body-error" @endif>{{ $postError ? old('body') : '' }}</textarea>
                    @if ($postError)
                        <p class="studio-error" id="comment-body-error" role="alert">{{ $errors->first('body') }}</p>
                    @endif
                    <p class="studio-help">{{ number_format(\App\Studio\StudioProjectAggregate::COMMENT_MAX_LENGTH) }} 文字まで。改行できます。</p>
                    <button class="studio-button-primary mt-2" type="submit">投稿する</button>
                </form>
            </section>
        </div>

        {{-- 右の属性欄 --}}
        <aside class="w-full shrink-0 border-t border-gray-200 bg-white px-5 py-6 lg:w-80 lg:border-l lg:border-t-0">
            <dl class="space-y-4">
                <div class="grid grid-cols-[6rem_1fr] items-center gap-2">
                    <dt class="text-gray-500">Resource</dt>
                    <dd>{{ $resources->count() }} 件</dd>
                </div>
                <div class="grid grid-cols-[6rem_1fr] items-center gap-2">
                    <dt class="text-gray-500">作成日</dt>
                    <dd class="tabular-nums">{{ $project->created_at?->format('Y-m-d') }}</dd>
                </div>
                <div class="grid grid-cols-[6rem_1fr] items-center gap-2">
                    <dt class="text-gray-500">更新</dt>
                    <dd class="tabular-nums">{{ $project->updated_at?->format('Y-m-d H:i') }}</dd>
                </div>
            </dl>
            <p class="mt-6 border-t border-gray-200 pt-5">
                <a class="studio-link text-sm" href="{{ route('studio.resources.index', ['project' => $project->id]) }}">Resource 一覧でこのプロジェクトを見る →</a>
            </p>
        </aside>
    </div>
@endsection
