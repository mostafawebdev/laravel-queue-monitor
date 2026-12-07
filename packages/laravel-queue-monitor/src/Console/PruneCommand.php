<?php

namespace Mostafawebdev\QueueMonitor\Console;

use Illuminate\Console\Command;
use Mostafawebdev\QueueMonitor\Models\FailedJob;

class PruneCommand extends Command
{
    protected $signature = 'queue-monitor:prune {--days= : Days of history to keep}';

    protected $description = 'Delete queue failure records older than the retention window';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('queue-monitor.retention_days', 30));

        if ($days < 1) {
            $this->error('Keep at least one day of history.');

            return self::FAILURE;
        }

        $deleted = FailedJob::query()
            ->where('failed_at', '<', now()->subDays($days))
            ->delete();

        $this->info("Pruned {$deleted} failure record(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
