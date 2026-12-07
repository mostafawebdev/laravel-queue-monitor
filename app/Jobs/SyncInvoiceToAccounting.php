<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncInvoiceToAccounting implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $invoiceId = 1041, public string $reference = 'INV-1041')
    {
    }

    public function handle(): void
    {
        Log::info('Invoice pushed to accounting', ['invoice' => $this->invoiceId, 'reference' => $this->reference]);
    }
}
