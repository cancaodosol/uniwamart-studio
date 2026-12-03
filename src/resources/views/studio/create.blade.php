@extends('studio.layout')

@section('title', 'Resource の登録')

@section('content')
    <div class="flex items-center gap-2 border-b border-gray-200 bg-white px-6 py-2 text-xs text-gray-500">
        <a href="{{ route('studio.resources.index') }}" class="hover:text-gray-900">すべての Resource</a>
        <span aria-hidden="true">/</span>
        <span>新規登録</span>
    </div>

    <div class="max-w-2xl px-6 py-6 lg:px-8">
        <h1 class="text-xl font-semibold text-gray-900">
            Resource の登録@if ($kind !== null)<span class="font-normal text-gray-500">（{{ $kind->label() }}）</span>@endif
        </h1>

        @error('kind')
            <p class="studio-error" role="alert">{{ $message }}</p>
        @enderror

        @if ($kind === null)
            <p class="mt-4 text-gray-600">登録する種類を選んでください。</p>
            <ul class="studio-card mt-3 divide-y divide-gray-100">
                @foreach ($kinds as $option)
                    <li><a href="{{ route('studio.resources.create', array_filter(['kind' => $option, 'project' => request('project')])) }}" class="block px-4 py-2.5 text-gray-900 hover:bg-gray-50 hover:text-blue-700">{{ $option->label() }}</a></li>
                @endforeach
            </ul>
        @else
            <form method="post" action="{{ route('studio.resources.store') }}" class="studio-card mt-5 flex flex-col gap-4 p-5">
                @csrf
                <input type="hidden" name="kind" value="{{ $kind->value }}">
                @include('studio.name-field', ['name' => old('name')])
                @include('studio.project-field', ['selected' => old('project_id', request('project'))])
                @include('studio.fields', ['url' => old('url'), 'manuscriptUrl' => old('manuscript_url'), 'summary' => old('summary')])
                @if ($kind->tracksProduction())
                    <div>
                        @include('studio.progress-select', ['kind' => $kind, 'selected' => old('progress'), 'optional' => true])
                    </div>
                @endif
                <div class="flex items-center gap-4 pt-1">
                    <button class="studio-button-primary" type="submit">登録する</button>
                    <a class="studio-link text-sm" href="{{ route('studio.resources.create') }}">種類を選び直す</a>
                </div>
            </form>
        @endif
    </div>
@endsection
