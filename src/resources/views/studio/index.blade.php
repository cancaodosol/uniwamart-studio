@extends('studio.layout')

@section('title', 'Resource 一覧')

@section('content')
    <section class="panel">
        <div class="row">
            <h1>Resource 一覧</h1>
            <a class="button" href="{{ route('studio.resources.create') }}">新規登録</a>
        </div>

        @if ($resources->isEmpty())
            <p>登録済みの Resource がありません。</p>
        @else
            <ul class="records">
                @foreach ($resources as $resource)
                    <li>
                        <a href="{{ route('studio.resources.show', $resource) }}">{{ $resource->kind->label() }} #{{ $resource->id }}</a>
                        @include('studio.progress', ['resource' => $resource])
                        @if ($resource->url !== null)
                            <p><a href="{{ $resource->url }}">{{ $resource->kind->urlLabel() }}</a></p>
                        @endif
                        @if ($resource->summary !== null)
                            <p class="summary">{{ $resource->summary }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @include('studio.pagination', ['pages' => $resources, 'label' => 'Resource 一覧'])
    </section>
@endsection
