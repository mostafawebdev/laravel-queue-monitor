<?php

namespace Mostafawebdev\QueueMonitor;

use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Mostafawebdev\QueueMonitor\Alerts\LogAlert;
use Mostafawebdev\QueueMonitor\Console\PruneCommand;
use Mostafawebdev\QueueMonitor\Contracts\AlertChannel;
use Mostafawebdev\QueueMonitor\Support\AlertGate;
use Mostafawebdev\QueueMonitor\Support\FailureRecorder;

class QueueMonitorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/queue-monitor.php', 'queue-monitor');

        $this->app->singleton(AlertChannel::class, LogAlert::class);
        $this->app->singleton(AlertGate::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'queue-monitor');

        if ($this->routesEnabled()) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        Event::listen(JobFailed::class, [FailureRecorder::class, 'handle']);

        if ($this->app->runningInConsole()) {
            $this->commands([PruneCommand::class]);

            $this->publishes([
                __DIR__.'/../config/queue-monitor.php' => config_path('queue-monitor.php'),
            ], 'queue-monitor-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/queue-monitor'),
            ], 'queue-monitor-views');
        }
    }

    protected function routesEnabled(): bool
    {
        return filled(config('queue-monitor.path'));
    }
}
