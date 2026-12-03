@extends('studio.layout')

@section('title', $project->name.' の編集')

@section('content')
    <div class="flex items-center gap-2 border-b border-gray-200 bg-white px-6 py-2 text-xs text-gray-500">
        <a href="{{ route('studio.projects.index') }}" class="hover:text-gray-900">プロジェクト</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('studio.projects.show', $project) }}" class="hover:text-gray-900">{{ $project->name }}</a>
        <span aria-hidden="true">/</span>
        <span>編集</span>
    </div>

    <div class="max-w-2xl px-6 py-6 lg:px-8">
        <h1 class="text-xl font-semibold text-gray-900">{{ $project->name }} の編集</h1>

        <form method="post" action="{{ route('studio.projects.update', $project) }}" class="studio-card mt-5 flex flex-col gap-4 p-5">
            @csrf
            @method('PATCH')
            @include('studio.projects.form', ['name' => old('name', $project->name), 'summary' => old('summary', $project->summary)])
            <div class="flex items-center gap-4 pt-1">
                <button class="studio-button-primary" type="submit">保存する</button>
                <a class="studio-link text-sm" href="{{ route('studio.projects.show', $project) }}">詳細に戻る</a>
            </div>
        </form>
    </div>
@endsection
