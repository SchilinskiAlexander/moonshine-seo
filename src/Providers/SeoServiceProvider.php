<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Providers;

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;
use SchilinskiAlexander\MoonShineSeo\Http\Middleware\HandleNotFound;
use SchilinskiAlexander\MoonShineSeo\MoonShine\NotFoundResource;
use SchilinskiAlexander\MoonShineSeo\MoonShine\RedirectResource;
use SchilinskiAlexander\MoonShineSeo\MoonShine\SeoMetaResource;
use SchilinskiAlexander\MoonShineSeo\Support\AdapterRegistry;
use SchilinskiAlexander\MoonShineSeo\Support\ViewDataCapture;

final class SeoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/moonshine-seo.php', 'moonshine-seo');

        $this->app->singleton(AdapterRegistry::class);
        $this->app->scoped(ViewDataCapture::class);
    }

    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'moonshine-seo');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'moonshine-seo');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');

        $this->registerNotFoundMiddleware();

        // Daten der ersten View (vom Controller) für die SEO-Erkennung merken.
        View::composer('*', static function (ViewContract $view): void {
            app(ViewDataCapture::class)->remember($view->getData());
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/moonshine-seo.php' => config_path('moonshine-seo.php'),
            ], 'moonshine-seo-config');

            $this->publishes([
                __DIR__.'/../../lang' => $this->app->langPath('vendor/moonshine-seo'),
            ], 'moonshine-seo-lang');
        }

        $core->resources([
            SeoMetaResource::class,
            RedirectResource::class,
            NotFoundResource::class,
        ]);
    }

    /**
     * Globale Middleware, damit auch 404 ohne passende Route erfasst werden.
     * Laravel setzt die globale Middleware beim Auflösen des Kernels neu,
     * daher sofort (falls schon aufgelöst) und nach dem Auflösen eintragen.
     */
    private function registerNotFoundMiddleware(): void
    {
        $push = static function (mixed $kernel): void {
            if ($kernel instanceof Kernel) {
                $kernel->pushMiddleware(HandleNotFound::class);
            }
        };

        if ($this->app->resolved(HttpKernel::class)) {
            $push($this->app->make(HttpKernel::class));
        }

        $this->app->afterResolving(HttpKernel::class, $push);
    }
}
