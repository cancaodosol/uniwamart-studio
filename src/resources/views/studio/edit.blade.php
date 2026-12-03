@extends('studio.layout')

@section('title', 'Resource の編集')

@section('content')
    <section class="panel">
        <div class="row">
            <h1>{{ $resource->kind->label() }} #{{ $resource->id }} の編集</h1>
            <a href="{{ route('studio.resources.show', $resource) }}">詳細に戻る</a>
        </div>

        @error('kind')
            <p class="error" role="alert">{{ $message }}</p>
        @enderror

        @if ($resource->kind->urlLabel() !== null)
            <form method="post" action="{{ route('studio.resources.update', $resource) }}">
                @csrf
                @method('PATCH')
                @include('studio.fields', [
                    'kind' => $resource->kind,
                    'url' => old('url', $resource->url),
                    'summary' => old('summary', $resource->summary),
                ])
                <button class="button" type="submit">保存する</button>
            </form>
        @else
            <p>この種類には編集できる項目がありません。</p>
        @endif
    </section>
@endsection
