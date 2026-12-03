@php($active = $currentFilter === $value)
@php($count = $filterCounts[$value])
<li>
    <a href="{{ route('studio.resources.index', $value === '' ? [] : ['filter' => $value]) }}"
        @if ($active) aria-current="page" @endif
        class="flex items-center justify-between gap-3 rounded-md px-3 py-1.5 {{ $active ? 'bg-blue-50 font-medium text-blue-700' : ($count === 0 ? 'text-gray-400 hover:bg-gray-100' : 'text-gray-700 hover:bg-gray-100') }}">
        {{ $label }}
        <span class="text-xs {{ $active ? '' : ($count === 0 ? 'text-gray-300' : 'text-gray-500') }}">{{ $count }}</span>
    </a>
</li>
