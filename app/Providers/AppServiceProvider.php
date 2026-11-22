<?php

namespace App\Providers;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Services\CartService;
use App\Services\SettingService;
use App\Services\ThemeService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingService::class);
        $this->app->singleton(ThemeService::class);
        $this->app->scoped(CartService::class);
    }

    public function boot(): void
    {
        Gate::define('access-admin', fn ($user) => $user->isStaff());

        Blade::if('admin', fn () => auth()->check() && auth()->user()->isStaff());

        Blade::directive('money', fn ($expression) => "<?php echo e(money($expression)); ?>");

        View::composer(['store.*', 'components.store.*', 'layouts.store', 'errors.*'], function ($view) {
            if (request()->routeIs('admin.*') && ! str_starts_with((string) $view->getName(), 'errors.')) {
                return;
            }

            $view->with([
                'cartCount' => app(CartService::class)->count(),
                'headerMenu' => Menu::location('header'),
                'footerMenu' => Menu::location('footer_1'),
                'footerMenuTwo' => Menu::location('footer_2'),
                'footerPages' => Page::published()->where('show_in_footer', true)->orderBy('position')->get(),
                'navCategories' => Category::active()->roots()->orderBy('position')->with('children')->get(),
                'orderStatuses' => OrderStatus::cases(),
            ]);
        });
    }
}
