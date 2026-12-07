<?php

namespace Mostafawebdev\QueueMonitor\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Mostafawebdev\QueueMonitor\Models\FailedJob;

class FailureController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'queue' => $request->string('queue')->toString(),
            'job' => $request->string('job')->toString(),
            'state' => $request->string('state')->toString(),
            'q' => $request->string('q')->toString(),
        ];

        $failures = FailedJob::query()
            ->when($filters['queue'] !== '', fn ($q) => $q->forQueue($filters['queue']))
            ->when($filters['job'] !== '', fn ($q) => $q->forJob($filters['job']))
            ->when($filters['state'] === 'open', fn ($q) => $q->open())
            ->when($filters['state'] === 'resolved', fn ($q) => $q->whereNotNull('resolved_at'))
            ->when($filters['q'] !== '', fn ($q) => $q->search($filters['q']))
            ->orderByDesc('failed_at')
            ->paginate((int) config('queue-monitor.per_page', 15))
            ->withQueryString();

        return view('queue-monitor::index', [
            'failures' => $failures,
            'filters' => $filters,
            'stats' => [
                'open' => FailedJob::query()->open()->count(),
                'day' => FailedJob::query()->where('failed_at', '>=', now()->subDay())->count(),
                'retried' => FailedJob::query()->where('retry_count', '>', 0)->count(),
                'queues' => FailedJob::query()->distinct()->count('queue'),
            ],
            'queues' => FailedJob::query()->distinct()->orderBy('queue')->pluck('queue'),
            'jobs' => FailedJob::query()->distinct()->orderBy('job')->pluck('job'),
        ]);
    }

    public function show(FailedJob $failure)
    {
        return view('queue-monitor::show', ['failure' => $failure]);
    }

    public function retry(FailedJob $failure): RedirectResponse
    {
        if ($failure->retry()) {
            return back()->with('status', 'Queued '.$failure->shortJob().' again.');
        }

        return back()->with('error', 'No payload left for this failure, so there is nothing to push back onto the queue.');
    }

    public function retryAll(Request $request): RedirectResponse
    {
        $queue = $request->string('queue')->toString();

        $failures = FailedJob::query()
            ->open()
            ->when($queue !== '', fn ($q) => $q->forQueue($queue))
            ->orderBy('failed_at')
            ->limit(50)
            ->get();

        $retried = 0;

        foreach ($failures as $failure) {
            if ($failure->retry()) {
                $retried++;
            }
        }

        return back()->with('status', "Queued {$retried} of {$failures->count()} failure(s) again.");
    }

    public function resolve(FailedJob $failure): RedirectResponse
    {
        $failure->resolve('manual');

        return back()->with('status', 'Marked as handled.');
    }

    public function prune(): RedirectResponse
    {
        $days = (int) config('queue-monitor.retention_days', 30);

        $deleted = FailedJob::query()->where('failed_at', '<', now()->subDays($days))->delete();

        return back()->with('status', "Pruned {$deleted} record(s) older than {$days} days.");
    }
}
