<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Mostafawebdev\QueueMonitor\Models\FailedJob;
use Tests\TestCase;

class PruneTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_deletes_records_past_the_retention_window(): void
    {
        $this->record(now()->subDays(40));
        $this->record(now()->subDays(2));

        $this->artisan('queue-monitor:prune')->assertSuccessful();

        $this->assertSame(1, FailedJob::count());
        $this->assertSame(2, (int) FailedJob::sole()->failed_at->diffInDays(now()));
    }

    public function test_the_window_can_be_overridden(): void
    {
        $this->record(now()->subDays(4));

        $this->artisan('queue-monitor:prune', ['--days' => 1])->assertSuccessful();

        $this->assertSame(0, FailedJob::count());
    }

    private function record($at): void
    {
        FailedJob::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'connection' => 'database',
            'queue' => 'mail',
            'job' => 'App\Jobs\SendReceiptEmail',
            'exception_class' => 'RuntimeException',
            'exception_message' => 'boom',
            'attempts' => 1,
            'failed_at' => $at,
        ]);
    }
}
