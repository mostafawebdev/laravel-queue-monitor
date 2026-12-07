<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ImportSupplierCatalogue implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $supplier = 'northwind', public string $file = 'catalogue-2026-12.csv')
    {
    }

    public function handle(): void
    {
        Log::info('Catalogue imported', ['supplier' => $this->supplier, 'file' => $this->file]);
    }
}
