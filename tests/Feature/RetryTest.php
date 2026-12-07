<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mostafawebdev\QueueMonitor\Models\FailedJob;
use Tests\TestCase;

class RetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_retry_puts_the_original_payload_back_on_its_queue(): void
    {
        [$record, $uuid] = $this->storedFailure();

        $this->assertTrue($record->retry());

        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertSame(0, DB::table('failed_jobs')->where('uuid', $uuid)->count());

        $record->refresh();
        $this->assertSame(1, $record->retry_count);
        $this->assertSame('retried', $record->resolved_reason);
        $this->assertNotNull($record->resolved_at);
    }

    public function test_retry_refuses_when_the_payload_is_gone(): void
    {
        [$record] = $this->storedFailure();

        DB::table('failed_jobs')->delete();

        $this->assertFalse($record->retry());
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertNull($record->refresh()->resolved_at);
    }

    public function test_the_retry_button_redirects_back_with_a_message(): void
    {
        [$record] = $this->storedFailure();

        $response = $this->post(route('queue-monitor.retry', $record));

        $response->assertRedirect();
        $response->assertSessionHas('status');
        $this->assertSame(1, DB::table('jobs')->count());
    }

    public function test_retry_all_only_touches_open_failures(): void
    {
        [$open] = $this->storedFailure();
        [$handled] = $this->storedFailure();
        $handled->resolve('manual');

        $this->post(route('queue-monitor.retry-all'))->assertRedirect();

        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertSame('retried', $open->refresh()->resolved_reason);
        $this->assertSame('manual', $handled->refresh()->resolved_reason);
    }

    /**
     * @return array{0: FailedJob, 1: string}
     */
    private function storedFailure(): array
    {
        $uuid = (string) \Illuminate\Support\Str::uuid();
        $payload = json_encode(['uuid' => $uuid, 'displayName' => 'App\Jobs\SendReceiptEmail']);

        DB::table('failed_jobs')->insert([
            'uuid' => $uuid,
            'connection' => 'database',
            'queue' => 'mail',
            'payload' => $payload,
            'exception' => 'RuntimeException: boom',
            'failed_at' => now()->subMinutes(5),
        ]);

        $record = FailedJob::create([
            'uuid' => $uuid,
            'connection' => 'database',
            'queue' => 'mail',
            'job' => 'App\Jobs\SendReceiptEmail',
            'payload' => $payload,
            'exception_class' => 'RuntimeException',
            'exception_message' => 'boom',
            'attempts' => 1,
            'failed_at' => now()->subMinutes(5),
        ]);

        return [$record, $uuid];
    }
}
