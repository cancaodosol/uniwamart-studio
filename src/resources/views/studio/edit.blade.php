@extends('studio.layout')

@section('title', $resource->displayName().' の編集')

@section('content')
    <section class="panel">
        <div class="row">
            <h1>{{ $resource->displayName() }} の編集</h1>
            <a href="{{ route('studio.resources.show', $resource) }}">詳細に戻る</a>
        </div>

        @error('kind')
            <p class="error" role="alert">{{ $message }}</p>
        @enderror

        <form method="post" action="{{ route('studio.resources.update', $resource) }}">
            @csrf
            @method('PATCH')
            @include('studio.name-field', ['name' => old('name', $resource->name)])
            @include('studio.fields', [
                'kind' => $resource->kind,
                'url' => old('url', $resource->url),
                'summary' => old('summary', $resource->summary),
            ])
            <button class="button" type="submit">保存する</button>
        </form>
    </section>
@endsection
