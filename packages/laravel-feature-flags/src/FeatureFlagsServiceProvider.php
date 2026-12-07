<?php

namespace Mostafawebdev\FeatureFlags;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Mostafawebdev\FeatureFlags\Console\FlagCommand;
use Mostafawebdev\FeatureFlags\Support\FlagRepository;
use Mostafawebdev\FeatureFlags\Support\FlagResolver;

class FeatureFlagsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/feature-flags.php', 'feature-flags');

        $this->app->singleton(FlagRepository::class);
        $this->app->singleton(FlagResolver::class);
        $this->app->singleton(FeatureManager::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'feature-flags');

        if (filled(config('feature-flags.path'))) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        Blade::directive('feature', function (string $expression) {
            return "<?php if (app(\\Mostafawebdev\\FeatureFlags\\FeatureManager::class)->active({$expression})): ?>";
        });

        Blade::directive('endfeature', function () {
            return '<?php endif; ?>';
        });

        if ($this->app->runningInConsole()) {
            $this->commands([FlagCommand::class]);

            $this->publishes([
                __DIR__.'/../config/feature-flags.php' => config_path('feature-flags.php'),
            ], 'feature-flags-config');
        }
    }
}
