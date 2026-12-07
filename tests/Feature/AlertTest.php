<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Mostafawebdev\QueueMonitor\Contracts\AlertChannel;
use Mostafawebdev\QueueMonitor\Events\RepeatedFailures;
use Mostafawebdev\QueueMonitor\Models\FailedJob;
use Mostafawebdev\QueueMonitor\Support\AlertGate;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_burst_of_failures_calls_the_channel_once(): void
    {
        $channel = new RecordingChannel;
        $this->app->instance(AlertChannel::class, $channel);

        config(['queue-monitor.alerts' => ['enabled' => true, 'after_failures' => 3, 'within_minutes' => 15]]);

        $gate = $this->app->make(AlertGate::class);

        foreach (range(1, 4) as $i) {
            $gate->inspect($this->failure($i));
        }

        $this->assertCount(1, $channel->sent);
        $this->assertSame(3, $channel->sent[0]->failures);
        $this->assertSame('App\Jobs\SyncInvoice', $channel->sent[0]->job);
    }

    public function test_nothing_is_sent_below_the_threshold(): void
    {
        $channel = new RecordingChannel;
        $this->app->instance(AlertChannel::class, $channel);

        config(['queue-monitor.alerts' => ['enabled' => true, 'after_failures' => 3, 'within_minutes' => 15]]);

        $gate = $this->app->make(AlertGate::class);
        $gate->inspect($this->failure(1));
        $gate->inspect($this->failure(2));

        $this->assertCount(0, $channel->sent);
    }

    public function test_old_failures_do_not_count_towards_a_new_burst(): void
    {
        $channel = new RecordingChannel;
        $this->app->instance(AlertChannel::class, $channel);

        config(['queue-monitor.alerts' => ['enabled' => true, 'after_failures' => 2, 'within_minutes' => 15]]);

        $this->failure(1, now()->subHours(2));
        $this->failure(2, now()->subHours(2));

        $this->app->make(AlertGate::class)->inspect($this->failure(3));

        $this->assertCount(0, $channel->sent);
    }

    public function test_alerts_can_be_switched_off(): void
    {
        $channel = new RecordingChannel;
        $this->app->instance(AlertChannel::class, $channel);

        config(['queue-monitor.alerts' => ['enabled' => false, 'after_failures' => 1, 'within_minutes' => 15]]);

        $this->app->make(AlertGate::class)->inspect($this->failure(1));

        $this->assertCount(0, $channel->sent);
    }

    private function failure(int $i, $at = null): FailedJob
    {
        return FailedJob::create([
            'uuid' => sprintf('00000000-0000-4000-8000-00000000000%d', $i),
            'connection' => 'database',
            'queue' => 'mail',
            'job' => 'App\Jobs\SyncInvoice',
            'exception_class' => 'RuntimeException',
            'exception_message' => 'boom',
            'attempts' => 1,
            'failed_at' => $at ?? now(),
        ]);
    }
}

class RecordingChannel implements AlertChannel
{
    public array $sent = [];

    public function send(RepeatedFailures $event): void
    {
        $this->sent[] = $event;
    }
}
