<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateMonthlyReport implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $period = '2026-11')
    {
    }

    public function handle(): void
    {
        Log::info('Report generated', ['period' => $this->period]);
    }
}
