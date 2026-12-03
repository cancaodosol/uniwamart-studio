@extends('studio.layout')

@section('title', 'ファイルを保存できませんでした')

@section('content')
    <section class="panel">
        <h1>ファイルを保存できませんでした</h1>
        <p class="error" role="alert">送信したファイルの合計が大きすぎるため、今回選んだファイルは 1 件も保存していません。保存済みのファイルはそのまま残っています。</p>
        <p>一度に送るファイルを減らしてから、もう一度アップロードしてください。</p>
        @if (is_string($back) && str_starts_with($back, url('/studio/')))
            <p><a href="{{ $back }}">元の画面に戻る</a></p>
        @endif
    </section>
@endsection
