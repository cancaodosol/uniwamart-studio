<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
    }
}
