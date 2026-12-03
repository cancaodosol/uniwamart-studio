@extends('studio.layout')

@section('title', $project->name)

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

            @include('studio.comments', [
                'comments' => $comments,
                'storeUrl' => route('studio.projects.comments.store', $project),
                'commentUrl' => fn ($comment) => route('studio.projects.comments.update', [$project, $comment]),
            ])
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
