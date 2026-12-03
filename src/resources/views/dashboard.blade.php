<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    {{ __("You're logged in!") }}
                    @can(\App\Providers\AppServiceProvider::MANAGE_STUDIO)
                        <p class="mt-4"><a class="font-medium underline" href="{{ route('studio.resources.index') }}">Studio を開く</a></p>
                    @else
                        <p class="mt-4">Studio を使うには進捗管理者の権限が必要です。管理者に権限の付与を依頼してください。</p>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
