<?php

namespace Mostafawebdev\QueueMonitor\Support;

use Mostafawebdev\QueueMonitor\Contracts\AlertChannel;
use Mostafawebdev\QueueMonitor\Events\RepeatedFailures;
use Mostafawebdev\QueueMonitor\Models\FailedJob;

/**
 * Decides whether a failure is part of a burst worth waking someone for.
 *
 * The rule is deliberately boring: the same job class failing N times inside
 * a window alerts once, then stays quiet until the window moves past the last
 * alert. A job that fails constantly should not page every ten seconds.
 */
class AlertGate
{
    public function __construct(private readonly AlertChannel $channel)
    {
    }

    public function inspect(FailedJob $failure): ?RepeatedFailures
    {
        $config = config('queue-monitor.alerts', []);

        if (! ($config['enabled'] ?? false)) {
            return null;
        }

        $threshold = (int) ($config['after_failures'] ?? 3);
        $window = (int) ($config['within_minutes'] ?? 15);
        $since = now()->subMinutes($window);

        $failures = FailedJob::query()
            ->where('job', $failure->job)
            ->where('failed_at', '>=', $since)
            ->count();

        if ($failures < $threshold) {
            return null;
        }

        $alreadyAlerted = FailedJob::query()
            ->where('job', $failure->job)
            ->whereNotNull('alerted_at')
            ->where('alerted_at', '>=', $since)
            ->exists();

        if ($alreadyAlerted) {
            return null;
        }

        $event = new RepeatedFailures($failure->job, $failures, $window, $failure);

        $this->channel->send($event);

        $failure->forceFill(['alerted_at' => now()])->save();

        return $event;
    }
}
