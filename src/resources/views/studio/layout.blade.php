<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Studio</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f5f6f2; color: #182b24; font: 1rem/1.6 system-ui, sans-serif; }
        header { background: #183d30; color: #fff; }
        header a { color: inherit; text-decoration: none; }
        .container { max-width: 60rem; margin: 0 auto; padding: 1rem clamp(1rem, 4vw, 2.5rem); }
        main.container { padding-block: 2.5rem; }
        .panel { background: #fff; border: 1px solid #d6dfd8; border-radius: .75rem; padding: clamp(1rem, 4vw, 2rem); }
        .panel + .panel { margin-top: 1rem; }
        h1, h2 { line-height: 1.25; margin: 0 0 1rem; }
        h1 { font-size: clamp(1.6rem, 5vw, 2.25rem); }
        h2 { font-size: 1.25rem; }
        a { color: #215841; text-underline-offset: .2em; overflow-wrap: anywhere; }
        :focus-visible { outline: 3px solid #947100; outline-offset: 3px; }
        .row { display: flex; align-items: baseline; justify-content: space-between; gap: .75rem 1rem; flex-wrap: wrap; }
        .button { display: inline-block; padding: .5rem 1rem; border: 1px solid #215841; border-radius: .4rem;
            background: #215841; color: #fff; text-decoration: none; font: inherit; cursor: pointer; }
        .button:hover { background: #183d30; }
        .records { list-style: none; margin: 0; padding: 0; }
        .records li { padding: .8rem 0; border-top: 1px solid #d6dfd8; }
        .records p { margin: .3rem 0 0; }
        label, dt { font-weight: 600; display: block; }
        dd { margin: 0 0 1rem; }
        input, textarea, select { display: block; border: 1px solid #7c9084; border-radius: .4rem; background: #fff;
            color: inherit; font: inherit; width: 100%; max-width: 40rem; margin: .25rem 0 .75rem; padding: .5rem; }
        textarea { resize: vertical; }
        .summary { white-space: pre-wrap; overflow-wrap: anywhere; }
        .error { color: #a12323; }
        .pagination { margin-top: 1rem; display: flex; gap: 1.5rem; }
        .badge { display: inline-block; margin-left: .5rem; padding: 0 .5rem; border: 1px solid #947100; border-radius: 1rem;
            color: #5c4600; background: #fff8e0; font-size: .875rem; }
        .muted { color: #56685e; }
        fieldset { border: 1px solid #d6dfd8; border-radius: .5rem; margin: 0 0 1rem; padding: .75rem 1rem; }
        legend { font-weight: 600; padding: 0 .25rem; }
        .checkbox { display: flex; align-items: center; gap: .5rem; font-weight: 600; }
        .checkbox input { width: auto; margin: 0; }
        .link-button { background: none; border: 0; color: inherit; font: inherit; cursor: pointer; padding: 0; text-decoration: underline; }
        .status { background: #e6f2ea; border: 1px solid #9cc5ab; border-radius: .5rem; padding: .75rem 1rem; margin: 0 0 1rem; }
        .photos { list-style: none; margin: 0 0 1rem; padding: 0; display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(10rem, 1fr)); }
        .photos img { display: block; width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: .4rem; background: #eef1ee; }
        .photos p, .audios p { margin: .25rem 0 0; font-size: .875rem; overflow-wrap: anywhere; }
        .audios audio { width: 100%; max-width: 40rem; }
        .stage + .stage { margin-top: 1.25rem; padding-top: 1.25rem; border-top: 1px solid #d6dfd8; }
    </style>
</head>
<body>
    <header>
        <div class="container row">
            <a href="{{ route('studio.resources.index') }}"><strong>Studio</strong></a>
            <nav class="row">
                <a href="{{ url('/') }}">ホーム</a>
                @auth
                    <span>{{ auth()->user()->name }}</span>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="link-button" type="submit">ログアウト</button>
                    </form>
                @endauth
            </nav>
        </div>
    </header>
    <main class="container">
        @if (session('status'))
            <p class="status" role="status">{{ session('status') }}</p>
        @endif
        @yield('content')
    </main>
</body>
</html>
