<?php

namespace RequestAtlas;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Http\Kernel;
use RequestAtlas\Console\ClearCommand;
use RequestAtlas\Console\PruneCommand;
use RequestAtlas\Console\StatsCommand;
use Illuminate\Support\ServiceProvider;
use RequestAtlas\Console\InstallCommand;
use RequestAtlas\Contracts\StorageDriver;
use RequestAtlas\Services\AtlasCollector;
use RequestAtlas\Console\ShowTraceCommand;
use RequestAtlas\Watchers\DatabaseWatcher;
use Illuminate\Contracts\Events\Dispatcher;

use RequestAtlas\Console\ListTracesCommand;
use RequestAtlas\Console\ExportTraceCommand;
use RequestAtlas\Console\InspectNodeCommand;
use RequestAtlas\Console\AnalyzeTraceCommand;
use RequestAtlas\Storage\DatabaseStorageDriver;
use RequestAtlas\Http\Middleware\MonitorRequest;

class RequestAtlasServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/atlas.php', 'atlas');

        // Bind the Collector as a singleton so state persists throughout the request
        $this->app->singleton(AtlasCollector::class, function (Application $app) {
            return new AtlasCollector();
        });

        // Bind the StorageDriver interface to the Database implementation
        $this->app->bind(StorageDriver::class, function (Application $app) {
            return new DatabaseStorageDriver($app['db']->connection());
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(Dispatcher $events, AtlasCollector $collector): void
    {
        // 1. Smart Enable Check
        if ($this->shouldBeDisabled()) {
            // Even if disabled, we still register views/commands so the user can see existing data
            $this->loadViewsFrom(__DIR__ . '/../resources/views', 'atlas');
            $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'atlas');
            $this->registerCommands();
            $this->registerWebRoutes();
            return;
        }

        // 2. Sampling Check (Production performance)
        if (! $this->shouldSample()) {
            return;
        }

        // 3. Normal Registration
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'atlas');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'atlas');
        $this->registerWebRoutes();
        $this->registerCommands();

        // Register global middleware
        $kernel = $this->app->make(Kernel::class);
        $kernel->pushMiddleware(MonitorRequest::class);

        // Start the trace immediately
        $request = $this->app['request'];
        $method = method_exists($request, 'method') ? $request->method() : 'CLI';
        $uri = method_exists($request, 'path') ? $request->path() : 'console';
        
        $collector->startTrace($method, $uri);

        $this->registerWatchers($events, $collector);

        $this->app->terminating(function () use ($collector) {
            $this->finishTrace($collector);
        });
    }

    /**
     * Determine if Atlas should be disabled based on config and environment.
     */
    protected function shouldBeDisabled(): bool
    {
        $enabled = config('atlas.enabled');

        // If null, smart mode: disable in production
        if ($enabled === null) {
            return $this->app->isProduction();
        }

        return ! $enabled;
    }

    /**
     * Determine if the current request should be sampled.
     */
    protected function shouldSample(): bool
    {
        $rate = config('atlas.sample_rate', 1.0);

        if ($rate >= 1.0) {
            return true;
        }

        return (mt_rand() / mt_getrandmax()) <= $rate;
    }

    /**
     * Register web routes.
     */
    protected function registerWebRoutes(): void
    {
        if (! $this->app->routesAreCached()) {
            $router = $this->app['router'];
            
            $router->group(['middleware' => 'web', 'prefix' => 'atlas'], function ($router) {
                $router->get('/', [\RequestAtlas\Http\Controllers\AtlasController::class, 'index'])->name('atlas.index');
                $router->get('glossary', [\RequestAtlas\Http\Controllers\AtlasController::class, 'glossary'])->name('atlas.glossary');
                $router->get('locale/{locale}', [\RequestAtlas\Http\Controllers\AtlasController::class, 'changeLocale'])->name('atlas.locale');
                $router->get('compare/{baseId}/{compareId}', [\RequestAtlas\Http\Controllers\AtlasController::class, 'compare'])->name('atlas.compare');
                $router->delete('clear', [\RequestAtlas\Http\Controllers\AtlasController::class, 'clear'])->name('atlas.clear');
                $router->get('{traceId}', [\RequestAtlas\Http\Controllers\AtlasController::class, 'show'])->name('atlas.show');
            });
        }
    }

    /**
     * Register CLI commands.
     */
    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                \RequestAtlas\Console\InstallCommand::class,
                \RequestAtlas\Console\ListTracesCommand::class,
                \RequestAtlas\Console\ShowTraceCommand::class,
                \RequestAtlas\Console\InspectNodeCommand::class,
                \RequestAtlas\Console\AnalyzeTraceCommand::class,
                \RequestAtlas\Console\StatsCommand::class,
                \RequestAtlas\Console\PruneCommand::class,
                \RequestAtlas\Console\ClearCommand::class,
                \RequestAtlas\Console\ExportTraceCommand::class,
            ]);

            // Publish Assets
            $this->publishes([
                __DIR__.'/../config/atlas.php' => config_path('atlas.php'),
            ], 'atlas-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'atlas-migrations');
        }
    }

    /**
     * Determine if the current command should be ignored.
     */
    protected function shouldIgnoreCommand(): bool
    {
        $argv = $_SERVER['argv'] ?? [];
        $command = implode(' ', $argv);
        
        $patterns = config('atlas.ignore.commands', ['atlas:*']);

        foreach ($patterns as $pattern) {
            if (\Illuminate\Support\Str::is($pattern, $command)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if the current request should be ignored.
     */
    protected function shouldIgnoreRequest(): bool
    {
        $request = $this->app['request'];
        $uri = method_exists($request, 'path') ? $request->path() : '';

        $patterns = config('atlas.ignore.routes', []);

        foreach ($patterns as $pattern) {
            if (\Illuminate\Support\Str::is($pattern, $uri)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Register all available watchers.
     */
    protected function registerWatchers(Dispatcher $events, AtlasCollector $collector): void
    {
        // Controller & View Watchers
        (new \RequestAtlas\Watchers\ControllerWatcher($collector))->register($events);
        (new \RequestAtlas\Watchers\ViewWatcher($collector))->register($events);

        // Database Watcher
        (new \RequestAtlas\Watchers\DatabaseWatcher($collector))->register($events);

        // Cache Watcher
        (new \RequestAtlas\Watchers\CacheWatcher($collector))->register($events);

        // Event Watcher
        (new \RequestAtlas\Watchers\EventWatcher($collector))->register($events);

        // HTTP Client Watcher
        (new \RequestAtlas\Watchers\HttpClientWatcher($collector))->register($events);
    }

    /**
     * Finalize the trace.
     */
    protected function finishTrace(AtlasCollector $collector): void
    {
        // Check ignored routes (late check to ensure path is resolved)
        if ($this->shouldIgnoreRequest()) {
            return;
        }

        // 1. Finalize the trace object
        $trace = $collector->finishTrace(
            status: http_response_code() ?: 200, 
            memoryPeak: memory_get_peak_usage(true)
        );

        if (!$trace) {
            return;
        }

        // 2. Persist to storage
        try {
            /** @var \RequestAtlas\Contracts\StorageDriver $storage */
            $storage = $this->app->make(\RequestAtlas\Contracts\StorageDriver::class);
            $storage->save($trace);
        } catch (\Throwable $e) {
            // Fail silently
        }
    }
}
