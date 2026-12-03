@extends('studio.layout')

@section('title', $resource->displayName().' の編集')

@section('content')
    <div class="flex items-center gap-2 border-b border-gray-200 bg-white px-6 py-2 text-xs text-gray-500">
        <a href="{{ route('studio.resources.index') }}" class="hover:text-gray-900">すべての Resource</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('studio.resources.show', $resource) }}" class="hover:text-gray-900">{{ $resource->kind->label() }} #{{ $resource->id }}</a>
        <span aria-hidden="true">/</span>
        <span>編集</span>
    </div>

    <div class="max-w-2xl px-6 py-6 lg:px-8">
        <h1 class="text-xl font-semibold text-gray-900">{{ $resource->displayName() }} の編集</h1>

        @error('kind')
            <p class="studio-error" role="alert">{{ $message }}</p>
        @enderror

        <form method="post" action="{{ route('studio.resources.update', $resource) }}" class="studio-card mt-5 flex flex-col gap-4 p-5">
            @csrf
            @method('PATCH')
            @include('studio.name-field', ['name' => old('name', $resource->name)])
            @include('studio.project-field', ['selected' => old('project_id', $resource->project_id)])
            @include('studio.fields', [
                'kind' => $resource->kind,
                'url' => old('url', $resource->url),
                'manuscriptUrl' => old('manuscript_url', $resource->manuscript_url),
                'summary' => old('summary', $resource->summary),
            ])
            <div class="flex items-center gap-4 pt-1">
                <button class="studio-button-primary" type="submit">保存する</button>
                <a class="studio-link text-sm" href="{{ route('studio.resources.show', $resource) }}">詳細に戻る</a>
            </div>
        </form>
    </div>
@endsection
