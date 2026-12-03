@extends('studio.layout')

@section('title', 'プロジェクト一覧')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 bg-white px-6 py-3">
        <h1 class="text-base font-semibold text-gray-900">プロジェクト <span class="ml-1 font-normal text-gray-500">{{ $projects->total() }} 件</span></h1>
        <a class="studio-button-primary" href="{{ route('studio.projects.create') }}">＋ プロジェクトを作成</a>
    </div>

    @if ($projects->isEmpty())
        <p class="px-6 py-10 text-center text-gray-500">プロジェクトはまだありません。</p>
    @else
        <table id="project-list" class="w-full table-fixed border-collapse bg-white">
            <thead class="sticky top-12 z-10 bg-gray-50 text-left text-xs text-gray-500">
                <tr class="border-b border-gray-200">
                    <th scope="col" class="py-2 pl-6 pr-3 font-medium">名前</th>
                    <th scope="col" class="w-32 px-3 text-right font-medium">Resource</th>
                    <th scope="col" class="hidden w-48 pl-3 pr-6 text-right font-medium sm:table-cell">更新</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($projects as $project)
                    <tr class="group relative hover:bg-gray-50">
                        <td class="truncate py-2 pl-6 pr-3">
                            <a href="{{ route('studio.projects.show', $project) }}" class="text-gray-900 after:absolute after:inset-0 group-hover:text-blue-700">{{ $project->name }}</a>
                        </td>
                        <td class="px-3 text-right tabular-nums text-gray-600">{{ $project->resources_count }} 件</td>
                        <td class="hidden whitespace-nowrap pl-3 pr-6 text-right tabular-nums text-gray-500 sm:table-cell">
                            <time datetime="{{ $project->updated_at?->toIso8601String() }}">{{ $project->updated_at?->format('Y-m-d H:i') }}</time>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @include('studio.pagination', ['pages' => $projects, 'label' => 'プロジェクト一覧'])
@endsection
