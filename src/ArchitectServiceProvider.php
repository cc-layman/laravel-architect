<?php

namespace Layman\LaravelArchitect;

use Illuminate\Support\ServiceProvider;
use Layman\LaravelArchitect\Commands\ArchitectMakeCommand;

class ArchitectServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/architect.php', 'architect');
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/architect.php' => config_path('architect.php'),
        ], 'architect-config');

        $this->publishes([
            __DIR__.'/../stubs' => base_path(config('architect.publishes.stubs', 'artisan-generator-stubs')),
        ], 'architect-stubs');

        $this->commands([
            ArchitectMakeCommand::class,
        ]);
    }
}
