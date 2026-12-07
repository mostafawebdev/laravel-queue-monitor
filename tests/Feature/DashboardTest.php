<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Mostafawebdev\QueueMonitor\Models\FailedJob;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_lists_failures_newest_first(): void
    {
        $this->record('App\Jobs\Older', 'mail', now()->subHour(), 'Old error');
        $this->record('App\Jobs\Newer', 'default', now(), 'New error');

        $response = $this->get(route('queue-monitor.index'));

        $response->assertOk();
        $response->assertSeeInOrder(['Newer', 'Older']);
        $response->assertSee('New error');
    }

    public function test_it_filters_by_queue(): void
    {
        $this->record('App\Jobs\Mailing', 'mail', now(), 'Mail broke');
        $this->record('App\Jobs\Importing', 'imports', now(), 'Import broke');

        $response = $this->get(route('queue-monitor.index', ['queue' => 'imports']));

        $response->assertSee('Import broke');
        $response->assertDontSee('Mail broke');
    }

    public function test_it_searches_the_exception_text(): void
    {
        $this->record('App\Jobs\Mailing', 'mail', now(), 'Connection refused');
        $this->record('App\Jobs\Importing', 'imports', now(), 'Delimiter missing');

        $response = $this->get(route('queue-monitor.index', ['q' => 'delimiter']));

        $response->assertSee('Delimiter missing');
        $response->assertDontSee('Connection refused');
    }

    public function test_it_can_show_only_open_failures(): void
    {
        $this->record('App\Jobs\Open', 'mail', now(), 'Still broken');
        $handled = $this->record('App\Jobs\Handled', 'mail', now(), 'Already fixed');
        $handled->resolve('manual');

        $response = $this->get(route('queue-monitor.index', ['state' => 'open']));

        $response->assertSee('Still broken');
        $response->assertDontSee('Already fixed');
    }

    public function test_the_detail_page_shows_the_message_and_the_payload(): void
    {
        $record = $this->record('App\Jobs\Mailing', 'mail', now(), 'Connection refused');

        $response = $this->get(route('queue-monitor.show', $record));

        $response->assertOk();
        $response->assertSee('Connection refused');
        $response->assertSee('App\Jobs\Mailing');
    }

    private function record(string $job, string $queue, $at, string $message): FailedJob
    {
        return FailedJob::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'connection' => 'database',
            'queue' => $queue,
            'job' => $job,
            'payload' => json_encode(['displayName' => $job]),
            'exception_class' => 'RuntimeException',
            'exception_message' => $message,
            'exception_preview' => '#0 /app/app/Services/Billing.php(58): handle()',
            'attempts' => 2,
            'failed_at' => $at,
        ]);
    }
}
