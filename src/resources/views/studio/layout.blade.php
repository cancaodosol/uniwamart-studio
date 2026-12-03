<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Studio</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $onIndex = request()->routeIs('studio.resources.index');
    $currentFilter = $onIndex ? (string) ($filter ?? '') : null;
    $sidebarFilters = ['' => 'すべて', ...\App\Studio\ResourceList::FILTERS];
@endphp
<body class="min-h-screen bg-gray-50 font-sans text-sm text-gray-800 antialiased">
    <header class="fixed inset-x-0 top-0 z-30 flex h-12 items-center gap-3 border-b border-gray-200 bg-white px-4">
        <a href="{{ route('studio.resources.index') }}" class="shrink-0 font-semibold text-gray-900 lg:w-52">Studio</a>
        @if ($filterCounts !== null)
        <form method="get" action="{{ route('studio.resources.index') }}" role="search" class="relative w-full max-w-md">
            @if ($currentFilter)
                <input type="hidden" name="filter" value="{{ $currentFilter }}">
            @endif
            @if ($onIndex && is_string($project ?? null))
                <input type="hidden" name="project" value="{{ $project }}">
            @endif
            <label for="studio-search" class="sr-only">Resource を名前で検索</label>
            <svg class="pointer-events-none absolute left-2.5 top-2 h-4 w-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input id="studio-search" type="search" name="q" value="{{ $onIndex ? ($search ?? '') : '' }}" placeholder="Resource を名前・番号で検索"
                class="h-8 w-full rounded-md border-gray-200 bg-gray-100 pl-8 pr-3 text-sm placeholder:text-gray-400 focus:border-blue-500 focus:bg-white focus:ring-1 focus:ring-blue-500">
        </form>
        @endif
        <div class="ml-auto flex shrink-0 items-center gap-3 text-gray-600">
            @auth
                <span class="hidden items-center gap-2 sm:flex">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-gray-200 text-xs font-semibold text-gray-700" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <span>{{ auth()->user()->name }}</span>
                </span>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-gray-500 hover:text-gray-900">ログアウト</button>
                </form>
            @endauth
        </div>
    </header>

    <div class="pt-12">
        @if ($filterCounts !== null)
        <aside class="border-b border-gray-200 bg-white px-3 py-3 lg:fixed lg:bottom-0 lg:left-0 lg:top-12 lg:w-56 lg:overflow-y-auto lg:border-b-0 lg:border-r lg:py-4">
            <div class="flex flex-wrap items-center gap-2 lg:block">
                <details class="relative lg:mb-4">
                    <summary class="studio-button-primary w-full cursor-pointer list-none [&::-webkit-details-marker]:hidden">＋ 新規登録</summary>
                    <ul class="absolute left-0 z-20 mt-1 w-40 rounded-md border border-gray-200 bg-white py-1 shadow-lg lg:inset-x-0 lg:w-auto">
                        @foreach (\App\Studio\ResourceKind::registrable() as $kind)
                            <li><a href="{{ route('studio.resources.create', $kind) }}" class="block px-3 py-1.5 hover:bg-gray-100">{{ $kind->label() }}</a></li>
                        @endforeach
                        <li class="mt-1 border-t border-gray-100 pt-1"><a href="{{ route('studio.projects.create') }}" class="block px-3 py-1.5 hover:bg-gray-100">プロジェクト</a></li>
                    </ul>
                </details>
                @php($onProjects = request()->routeIs('studio.projects.*'))
                <nav aria-label="Studio のメニュー" class="lg:mb-3">
                    <a href="{{ route('studio.projects.index') }}" @if ($onProjects) aria-current="page" @endif
                        class="flex items-center gap-2 rounded-md px-3 py-1.5 {{ $onProjects ? 'bg-blue-50 font-medium text-blue-700' : 'text-gray-700 hover:bg-gray-100' }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                        プロジェクト
                    </a>
                </nav>
                <h2 class="mb-1 hidden px-3 text-xs font-semibold text-gray-500 lg:block">Resource</h2>
                <nav aria-label="Resource の絞り込み" class="w-full">
                    <ul class="flex flex-wrap gap-0.5 lg:block lg:space-y-0.5">
                        @foreach ($sidebarFilters as $value => $label)
                            @include('studio.sidebar-link', ['value' => $value, 'label' => $label])
                        @endforeach
                    </ul>
                    <h2 class="mt-3 px-3 text-xs font-semibold text-gray-500 lg:mt-5" id="sidebar-progress">進捗</h2>
                    <ul class="mt-1 flex flex-wrap gap-0.5 lg:block lg:space-y-0.5" aria-labelledby="sidebar-progress">
                        @foreach (\App\Studio\ResourceProgress::cases() as $progress)
                            @include('studio.sidebar-link', ['value' => $progress->value, 'label' => $progress->label()])
                        @endforeach
                    </ul>
                </nav>
            </div>
            <p class="mt-3 hidden px-3 text-xs leading-relaxed text-gray-400 lg:block">
                「公開予定が近い」は、公開予定日が今日から {{ \App\Studio\ResourceList::UPCOMING_DAYS }} 日以内で、まだ公開していないものです。
            </p>
        </aside>
        @endif

        <main class="min-w-0 {{ $filterCounts !== null ? 'lg:ml-56' : '' }}">
            @if (session('status'))
                <p class="border-b border-emerald-200 bg-emerald-50 px-6 py-2 text-emerald-800" role="status">{{ session('status') }}</p>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
