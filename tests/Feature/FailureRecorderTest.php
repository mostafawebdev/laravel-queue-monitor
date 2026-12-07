<?php

namespace Tests\Feature;

use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Mockery;
use Mostafawebdev\QueueMonitor\Models\FailedJob;
use RuntimeException;
use Tests\TestCase;

class FailureRecorderTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_it_records_the_parts_of_a_failure_a_person_reads(): void
    {
        Event::dispatch($this->failure('App\Jobs\SyncInvoice', 'Connection timed out'));

        $record = FailedJob::sole();

        $this->assertSame('App\Jobs\SyncInvoice', $record->job);
        $this->assertSame('mail', $record->queue);
        $this->assertSame('database', $record->connection);
        $this->assertSame(RuntimeException::class, $record->exception_class);
        $this->assertSame('Connection timed out', $record->exception_message);
        $this->assertSame(3, $record->attempts);
        $this->assertNotNull($record->failed_at);
        $this->assertNull($record->resolved_at);
    }

    public function test_the_same_failed_job_is_never_recorded_twice(): void
    {
        $event = $this->failure('App\Jobs\SyncInvoice', 'Connection timed out');

        Event::dispatch($event);
        Event::dispatch($event);

        $this->assertSame(1, FailedJob::count());
    }

    public function test_the_stack_preview_drops_vendor_frames(): void
    {
        $event = $this->failure('App\Jobs\SyncInvoice', 'Connection timed out');

        Event::dispatch($event);

        $preview = FailedJob::sole()->exception_preview;

        $this->assertStringContainsString('FailureRecorderTest.php', $preview);
        $this->assertStringNotContainsString('/vendor/', $preview);
    }

    public function test_a_failure_with_no_message_falls_back_to_the_exception_class(): void
    {
        Event::dispatch($this->failure('App\Jobs\SyncInvoice', ''));

        $this->assertSame(RuntimeException::class, FailedJob::sole()->exception_message);
    }

    private function failure(string $jobClass, string $message): JobFailed
    {
        $job = Mockery::mock(Job::class);
        $job->shouldReceive('resolveName')->andReturn($jobClass);
        $job->shouldReceive('getQueue')->andReturn('mail');
        $job->shouldReceive('getRawBody')->andReturn('{"displayName":"'.$jobClass.'"}');
        $job->shouldReceive('attempts')->andReturn(3);
        $job->shouldReceive('uuid')->andReturn('9d8c2f7e-4b1a-4f4e-9d1e-6c2b5a7f0e11');

        return new JobFailed('database', $job, new RuntimeException($message));
    }
}
