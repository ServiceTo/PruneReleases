<?php

namespace ServiceTo\PruneReleases;

use Illuminate\Support\ServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use ServiceTo\PruneReleases\Console\PruneReleasesCommand;

class PruneReleasesServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/prune-releases.php',
            'prune-releases'
        );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publish config file
        $this->publishes([
            __DIR__.'/../config/prune-releases.php' => config_path('prune-releases.php'),
        ], 'prune-releases-config');

        // Register commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                PruneReleasesCommand::class,
            ]);
        }

        // Schedule the prune command
        $this->app->booted(function () {
            $schedule = $this->app->make(Schedule::class);
            $scheduleConfig = config('prune-releases.schedule', 'daily');

            $command = $schedule->command('releases:prune --no-interaction');

            // Apply the schedule based on config
            match ($scheduleConfig) {
                'hourly' => $command->hourly(),
                'daily' => $command->daily(),
                'weekly' => $command->weekly(),
                default => $command->cron($scheduleConfig),
            };

            // Add identifier for easier debugging
            $command->name('prune-releases');
        });
    }
}
