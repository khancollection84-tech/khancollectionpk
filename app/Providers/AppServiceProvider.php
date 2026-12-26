<?php

namespace App\Providers;

use App\Services\CartService;
use App\Services\GuestToken;
use App\Services\WishlistService;
use App\Support\LoginThrottle;
use App\View\Composers\StorefrontComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One instance per request so badge counts / heart states are computed once.
        $this->app->singleton(GuestToken::class, fn ($app) => new GuestToken($app['session.store']));
        $this->app->singleton(\App\Services\CatalogService::class);
        $this->app->singleton(CartService::class);
        $this->app->singleton(WishlistService::class);
        $this->app->singleton(\App\View\Composers\AdminComposer::class);
    }

    public function boot(): void
    {
        // Storefront shell only — the admin and error layouts must not run cart/wishlist queries.
        View::composer(['layouts.app', 'partials.storefront.*', 'storefront.*'], StorefrontComposer::class);
        View::composer(['layouts.admin', 'partials.admin.sidebar', 'partials.admin.topbar'], \App\View\Composers\AdminComposer::class);

        // @invalid('field') / @invalid('field', 'bag') inside a form tag: marks a failing field (red border + screen readers).
        Blade::directive('invalid', fn (string $expression) => "<?php echo \\App\\Support\\FormErrors::attributes(\$errors, {$expression}); ?>");

        RateLimiter::for('login', fn (Request $r) => LoginThrottle::limit($r, 'customer', 'store.account', 'login'));
        RateLimiter::for('register', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('checkout', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('contact', fn (Request $r) => Limit::perMinutes(10, 5)->by($r->ip()));
        RateLimiter::for('track', fn (Request $r) => Limit::perMinute(6)->by($r->ip()));
        RateLimiter::for('admin-login', fn (Request $r) => LoginThrottle::limit($r, 'admin', 'admin.login'));
        RateLimiter::for('search', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
        RateLimiter::for('cart', fn (Request $r) => Limit::perMinute(90)->by($r->ip()));
    }
}
