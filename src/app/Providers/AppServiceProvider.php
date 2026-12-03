<?php

namespace App\Providers;

use App\Models\User;
use App\Studio\ResourceList;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Studio の進捗管理機能（Resource とそのファイル）を使える権限。 */
    public const MANAGE_STUDIO = 'manage-studio';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define(self::MANAGE_STUDIO, fn (User $user): bool => (bool) $user->is_studio_manager);

        // Studio のサイドバーには、絞り込みごとの件数をどの画面でも出す。
        // 413 の画面はログイン確認より前に描画されるため、権限がなければ件数を数えず、サイドバーも出さない。
        View::composer('studio.layout', function ($view) {
            $view->with('filterCounts', Gate::allows(self::MANAGE_STUDIO) ? ResourceList::counts() : null);
        });
    }
}
