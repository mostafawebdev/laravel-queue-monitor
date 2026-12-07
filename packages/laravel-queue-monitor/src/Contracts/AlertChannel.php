<?php

namespace Mostafawebdev\QueueMonitor\Contracts;

use Mostafawebdev\QueueMonitor\Events\RepeatedFailures;

interface AlertChannel
{
    /**
     * Called once per burst of failures for a single job class.
     */
    public function send(RepeatedFailures $event): void;
}
