@extends('studio.layout')

@section('title', 'Resource 一覧')

@php
    $heading = $filter === null ? 'すべての Resource' : \App\Studio\ResourceList::filterLabel($filter);
    $projectLabel = match (true) {
        $project === null => null,
        $project === \App\Studio\ResourceList::NO_PROJECT => 'プロジェクトなし',
        default => $projects->firstWhere('id', (int) $project)?->name,
    };
    $columns = [
        'name' => ['名前', 'py-2 pl-6 pr-3'],
        'kind' => ['種類', 'w-20 px-3'],
        'project' => ['プロジェクト', 'hidden w-40 px-3 lg:table-cell'],
        'progress' => ['進捗', 'w-36 px-3'],
        'planned_on' => ['公開予定日', 'hidden w-28 px-3 sm:table-cell'],
        'waiting' => ['収録待ち', 'hidden w-24 px-3 md:table-cell'],
        'updated_at' => ['更新', 'hidden w-32 pl-3 pr-6 text-right md:table-cell'],
    ];
@endphp

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 bg-white px-6 py-3">
        <h1 class="text-base font-semibold text-gray-900">
            {{ $heading }}
            @if ($projectLabel !== null)
                <span class="font-normal text-gray-600" id="project-filter-label">／ {{ $projectLabel }}</span>
            @endif
            @if ($search !== '')
                <span class="font-normal text-gray-600">:「{{ $search }}」の検索結果</span>
            @endif
            <span class="ml-1 font-normal text-gray-500">{{ $resources->total() }} 件</span>
        </h1>
        <div class="flex flex-wrap items-center gap-4 text-xs text-gray-500">
            {{-- プロジェクトでの絞り込み。サイドバーの絞り込み・検索・並べ替えはそのまま保つ。 --}}
            <form method="get" action="{{ route('studio.resources.index') }}" class="flex items-center gap-1.5">
                @foreach (['filter' => $filter, 'q' => $search !== '' ? $search : null, 'sort' => request('sort'), 'direction' => request('direction')] as $key => $value)
                    @if (is_string($value) && $value !== '')
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="project-filter">プロジェクト</label>
                <select id="project-filter" name="project" onchange="this.form.requestSubmit()"
                    class="h-7 rounded-md border-gray-300 py-0 pl-2 pr-7 text-xs text-gray-700 focus:border-blue-500 focus:ring-blue-500">
                    <option value="">すべて</option>
                    <option value="{{ \App\Studio\ResourceList::NO_PROJECT }}" @selected($project === \App\Studio\ResourceList::NO_PROJECT)>プロジェクトなし</option>
                    @foreach ($projects as $option)
                        <option value="{{ $option->id }}" @selected($project === (string) $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="studio-button px-2 py-0.5 text-xs">絞り込む</button></noscript>
            </form>
            @if ($search !== '')
                <a class="studio-link" href="{{ route('studio.resources.index', $filter === null ? [] : ['filter' => $filter]) }}">検索を解除</a>
            @endif
            @if ($resources->total() > 0)
                <span>{{ $resources->firstItem() }}–{{ $resources->lastItem() }} / {{ $resources->total() }}</span>
            @endif
            <a class="studio-link" href="{{ route('studio.resources.create') }}">新規登録</a>
        </div>
    </div>

    @if ($resources->isEmpty())
        <p class="px-6 py-10 text-center text-gray-500">
            @if ($search !== '')
                「{{ $search }}」に一致する Resource はありません。
            @elseif ($filter !== null)
                {{ $heading }}の Resource はありません。
            @else
                登録済みの Resource がありません。
            @endif
        </p>
    @else
        <table id="resource-list" class="w-full table-fixed border-collapse bg-white">
            <thead class="sticky top-12 z-10 bg-gray-50 text-left text-xs text-gray-500">
                <tr class="border-b border-gray-200">
                    @foreach ($columns as $column => [$label, $class])
                        <th scope="col" class="{{ $class }} font-medium"
                            @if ($sort === $column) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                            @if (in_array($column, \App\Studio\ResourceList::SORTS, true))
                                @php($next = $sort === $column && $direction === 'asc' ? 'desc' : ($sort === $column ? 'asc' : ($column === 'updated_at' ? 'desc' : 'asc')))
                                <a href="{{ request()->fullUrlWithQuery(['sort' => $column, 'direction' => $next, 'page' => null]) }}"
                                    class="{{ $sort === $column ? 'text-gray-900' : 'hover:text-gray-900' }}">
                                    {{ $label }}@if ($sort === $column) {{ $direction === 'asc' ? '↑' : '↓' }}@endif
                                </a>
                            @else
                                {{ $label }}
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($resources as $resource)
                    <tr class="group relative hover:bg-gray-50">
                        <td class="truncate py-1.5 pl-6 pr-3">
                            {{-- 行のどこを押しても詳細を開けるよう、リンクの当たり判定を行全体に広げる。 --}}
                            <a href="{{ route('studio.resources.show', $resource) }}"
                                class="after:absolute after:inset-0 group-hover:text-blue-700 {{ $resource->name === null ? 'text-gray-400' : 'text-gray-900' }}">{{ $resource->name ?? '名前未設定' }}</a>
                        </td>
                        <td class="px-3 text-gray-600">{{ $resource->kind->label() }}</td>
                        <td class="relative z-[1] hidden truncate px-3 lg:table-cell">
                            @if ($resource->project)
                                <a href="{{ route('studio.projects.show', $resource->project) }}" class="text-gray-600 hover:text-blue-700 hover:underline">{{ $resource->project->name }}</a>
                            @endif
                        </td>
                        <td class="px-3">
                            @if ($resource->progress !== null)
                                @include('studio.progress-badge', ['progress' => $resource->progress])
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                            @if ($resource->waiting_for_recording)
                                <span class="md:hidden">@include('studio.waiting-badge')</span>
                            @endif
                        </td>
                        <td class="hidden px-3 tabular-nums sm:table-cell {{ $resource->planned_on ? 'text-gray-700' : 'text-gray-300' }}">
                            {{ $resource->planned_on?->format('Y-m-d') ?? '—' }}
                        </td>
                        <td class="hidden px-3 md:table-cell">
                            @if ($resource->waiting_for_recording)
                                @include('studio.waiting-badge')
                            @endif
                        </td>
                        <td class="hidden whitespace-nowrap pl-3 pr-6 text-right tabular-nums text-gray-500 md:table-cell">
                            <time datetime="{{ $resource->updated_at?->toIso8601String() }}">{{ $resource->updated_at?->format('m/d H:i') }}</time>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @include('studio.pagination', ['pages' => $resources, 'label' => 'Resource 一覧'])
@endsection
