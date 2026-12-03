@extends('studio.layout')

@section('title', 'Resource の登録')

@section('content')
    <section class="panel">
        <h1>Resource の登録</h1>

        @error('kind')
            <p class="error" role="alert">{{ $message }}</p>
        @enderror

        @if ($kind === null)
            <p>登録する種類を選んでください。</p>
            <ul class="records">
                @foreach ($kinds as $option)
                    <li><a href="{{ route('studio.resources.create', $option) }}">{{ $option->label() }}</a></li>
                @endforeach
            </ul>
        @else
            <div class="row">
                <h2>{{ $kind->label() }}</h2>
                <a href="{{ route('studio.resources.create') }}">種類を選び直す</a>
            </div>
            <form method="post" action="{{ route('studio.resources.store') }}">
                @csrf
                <input type="hidden" name="kind" value="{{ $kind->value }}">
                @include('studio.name-field', ['name' => old('name')])
                @include('studio.fields', ['url' => old('url'), 'summary' => old('summary')])
                @if ($kind->tracksProduction())
                    @include('studio.progress-select', ['kind' => $kind, 'selected' => old('progress'), 'optional' => true])
                @endif
                <button class="button" type="submit">登録する</button>
            </form>
        @endif
    </section>
@endsection
