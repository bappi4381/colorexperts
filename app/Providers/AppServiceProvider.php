<?php

namespace App\Providers;

use App\Blocks\BlockRegistry;
use App\Enums\MenuLocation;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use App\Models\PricingSample;
use App\Models\PricingTier;
use App\Observers\DivisionObserver;
use App\Observers\MenuItemObserver;
use App\Observers\MenuObserver;
use App\Observers\PageObserver;
use App\Observers\PricingItemObserver;
use App\Observers\PricingNodeObserver;
use App\Observers\PricingPlanObserver;
use App\Observers\PricingSampleObserver;
use App\Observers\PricingTierObserver;
use App\Services\DivisionContext;
use App\Services\MenuService;
use App\Services\PricingService;
use App\Services\SettingsService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(DivisionContext::class);
        $this->app->singleton(BlockRegistry::class);
        $this->app->singleton(MenuService::class);
        $this->app->singleton(PricingService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('quote-upload-init', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('quote-upload-chunk', function (Request $request) {
            return Limit::perMinute(600)->by($request->ip());
        });

        Menu::observe(MenuObserver::class);
        MenuItem::observe(MenuItemObserver::class);
        Page::observe(PageObserver::class);
        Division::observe(DivisionObserver::class);
        PricingPlan::observe(PricingPlanObserver::class);
        PricingItem::observe(PricingItemObserver::class);
        PricingTier::observe(PricingTierObserver::class);
        PricingNode::observe(PricingNodeObserver::class);
        PricingSample::observe(PricingSampleObserver::class);

        View::composer(['front.partials.utility-bar', 'front.partials.site-header'], function ($view): void {
            $division = $view->getData()['division'] ?? null;

            if (! $division instanceof Division) {
                return;
            }

            $view->with([
                'topbarMenu' => app(MenuService::class)->tree($division, MenuLocation::Topbar),
                'siteSettings' => $view->getData()['siteSettings'] ?? app(SettingsService::class),
            ]);
        });
    }
}
