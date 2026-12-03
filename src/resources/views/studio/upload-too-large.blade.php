@extends('studio.layout')

@section('title', 'ファイルを保存できませんでした')

@section('content')
    <div class="max-w-2xl px-6 py-6 lg:px-8">
        <h1 class="text-xl font-semibold text-gray-900">ファイルを保存できませんでした</h1>
        <div class="mt-4 rounded-md border border-red-200 bg-red-50 p-4 text-red-800">
            <p role="alert">送信したファイルの合計が大きすぎるため、今回選んだファイルは 1 件も保存していません。保存済みのファイルはそのまま残っています。</p>
            <p class="mt-2">一度に送るファイルを減らしてから、もう一度アップロードしてください。</p>
        </div>
        @if (is_string($back) && str_starts_with($back, url('/studio/')))
            <p class="mt-4"><a class="studio-link" href="{{ $back }}">元の画面に戻る</a></p>
        @endif
    </div>
@endsection
