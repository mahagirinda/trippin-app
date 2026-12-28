<?php

namespace App\Providers;

use App\Services\DeepSeekService;
use App\Services\PexelsService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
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
        Paginator::useTailwind();

        View::composer('*', function (\Illuminate\View\View $view): void {
            $view->with('aiEnabled', app(DeepSeekService::class)->isConfigured());
            $view->with('pexelsEnabled', app(PexelsService::class)->isConfigured());
        });
    }
}
