<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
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
        View::composer('*', function ($view) {
            if (! app()->bound('view.globalCategories')) {
                $categories = Schema::hasTable('categories')
                    ? Category::withCount('products')->orderBy('order_index')->orderBy('name')->get()
                    : collect();
                app()->instance('view.globalCategories', $categories);
            }

            if (! app()->bound('view.footerSettings')) {
                $footerSettings = Schema::hasTable('settings')
                    ? Setting::getAll()
                    : collect();
                app()->instance('view.footerSettings', $footerSettings);
            }

            $categories = app('view.globalCategories');
            $view->with('globalCategories', $categories);
            $view->with('navbarCategories', $categories);
            $view->with('footerSettings', app('view.footerSettings'));
        });
    }
}
