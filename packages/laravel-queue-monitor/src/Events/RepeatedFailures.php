<?php

namespace Mostafawebdev\QueueMonitor\Events;

use Mostafawebdev\QueueMonitor\Models\FailedJob;

class RepeatedFailures
{
    public function __construct(
        public readonly string $job,
        public readonly int $failures,
        public readonly int $withinMinutes,
        public readonly FailedJob $latest,
    ) {
    }

    public function summary(): string
    {
        return sprintf(
            '%s failed %d times in the last %d minutes (latest: %s)',
            $this->job,
            $this->failures,
            $this->withinMinutes,
            $this->latest->exception_class,
        );
    }
}
