{{--
    プロジェクトと Resource で共通のコメント欄。古い順に並べ、投稿欄は一番下に置く。
    進捗管理者なら誰でも編集・削除できる。編集・削除のフォームは $commentUrl($comment) に送る（PATCH / DELETE）。
--}}
@php
    // 編集フォームの送信で入力エラーになったコメント。投稿フォームのエラーと区別する。
    $editing = old('editing');
@endphp
<section id="comments">
    <h2 class="studio-section-title">コメント <span class="font-normal">{{ $comments->count() }}</span></h2>
    @error('comment')
        <p class="studio-error mb-2" role="alert">{{ $message }}</p>
    @enderror

    @if ($comments->isEmpty())
        <p class="studio-card px-3 py-4 text-center text-gray-400">コメントはまだありません。</p>
    @else
        <ol class="space-y-3" id="comment-list">
            @foreach ($comments as $comment)
                @php($hasError = (string) $editing === (string) $comment->id && $errors->has('body'))
                <li class="studio-card px-4 py-3" id="comment-{{ $comment->id }}">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-gray-200 font-semibold text-gray-700" aria-hidden="true">{{ mb_substr($comment->author?->name ?? '?', 0, 1) }}</span>
                        <span class="comment-author font-medium text-gray-900">{{ $comment->author?->name ?? '退会したユーザー' }}</span>
                        <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->format('Y-m-d H:i') }}</time>
                        @if ($comment->edited_at)
                            <span class="comment-edited" title="{{ $comment->editor?->name ?? '退会したユーザー' }} が編集">（編集済み {{ $comment->edited_at->format('Y-m-d H:i') }}）</span>
                        @endif
                    </div>
                    <p class="comment-body mt-2 whitespace-pre-wrap break-words leading-relaxed">{{ $comment->body }}</p>

                    <div class="mt-2 flex items-start gap-3">
                        <details class="group flex-1" @if ($hasError) open @endif>
                            <summary class="inline cursor-pointer list-none text-xs text-blue-700 hover:underline [&::-webkit-details-marker]:hidden">編集</summary>
                            <form method="post" action="{{ $commentUrl($comment) }}" class="mt-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="editing" value="{{ $comment->id }}">
                                <label for="comment-{{ $comment->id }}-body" class="sr-only">コメントの本文</label>
                                <textarea id="comment-{{ $comment->id }}-body" name="body" rows="3" class="studio-input"
                                    maxlength="{{ \App\Studio\CommentBody::MAX_LENGTH }}"
                                    @if ($hasError) aria-invalid="true" aria-describedby="comment-{{ $comment->id }}-error" @endif>{{ $hasError ? old('body') : $comment->body }}</textarea>
                                @if ($hasError)
                                    <p class="studio-error" id="comment-{{ $comment->id }}-error" role="alert">{{ $errors->first('body') }}</p>
                                @endif
                                <button class="studio-button-primary mt-2" type="submit">保存する</button>
                            </form>
                        </details>
                        <form method="post" action="{{ $commentUrl($comment) }}"
                            onsubmit="return confirm('このコメントを削除しますか？')">
                            @csrf
                            @method('DELETE')
                            <button class="text-xs text-gray-500 hover:text-red-600 hover:underline" type="submit">削除</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif

    @php($postError = $editing === null && $errors->has('body'))
    <form method="post" action="{{ $storeUrl }}" class="mt-4">
        @csrf
        <label for="comment-body" class="studio-label">コメントを書く</label>
        <textarea id="comment-body" name="body" rows="3" class="studio-input mt-1" placeholder="経緯や決まったことを残しておきましょう"
            maxlength="{{ \App\Studio\CommentBody::MAX_LENGTH }}"
            @if ($postError) aria-invalid="true" aria-describedby="comment-body-error" @endif>{{ $postError ? old('body') : '' }}</textarea>
        @if ($postError)
            <p class="studio-error" id="comment-body-error" role="alert">{{ $errors->first('body') }}</p>
        @endif
        <p class="studio-help">{{ number_format(\App\Studio\CommentBody::MAX_LENGTH) }} 文字まで。改行できます。</p>
        <button class="studio-button-primary mt-2" type="submit">投稿する</button>
    </form>
</section>
