<?php

namespace Mostafawebdev\QueueMonitor\Alerts;

use Illuminate\Support\Facades\Log;
use Mostafawebdev\QueueMonitor\Contracts\AlertChannel;
use Mostafawebdev\QueueMonitor\Events\RepeatedFailures;

/**
 * The default channel: one warning in the application log. Swap it for your
 * own binding when you want a Slack message, an email or a pager.
 */
class LogAlert implements AlertChannel
{
    public function send(RepeatedFailures $event): void
    {
        Log::warning('[queue-monitor] '.$event->summary(), [
            'job' => $event->job,
            'failures' => $event->failures,
            'exception' => $event->latest->exception_class,
            'message' => $event->latest->exception_message,
        ]);
    }
}
