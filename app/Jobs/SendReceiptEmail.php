<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendReceiptEmail implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $to = 'buyer@example.com', public string $receipt = 'R-2291')
    {
    }

    public function handle(): void
    {
        Log::info('Receipt sent', ['to' => $this->to, 'receipt' => $this->receipt]);
    }
}
