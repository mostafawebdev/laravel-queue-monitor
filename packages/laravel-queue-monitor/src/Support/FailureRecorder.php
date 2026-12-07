<?php

namespace Mostafawebdev\QueueMonitor\Support;

use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Str;
use Mostafawebdev\QueueMonitor\Models\FailedJob;
use Throwable;

/**
 * Turns a JobFailed event into a row we can read later.
 *
 * Laravel already writes the payload to the `failed_jobs` table when the
 * database driver is in use. This recorder keeps the parts a person actually
 * reads: which job, which queue, why it broke, and how much of the stack is
 * worth showing on a page.
 */
class FailureRecorder
{
    public function __construct(private readonly AlertGate $alerts)
    {
    }

    public function handle(JobFailed $event): ?FailedJob
    {
        $job = $event->job;
        $exception = $event->exception;

        $uuid = $this->uuidFor($job);

        if ($uuid && FailedJob::where('uuid', $uuid)->exists()) {
            return null;
        }

        $failure = FailedJob::create([
            'uuid' => $uuid ?? (string) Str::uuid(),
            'connection' => $event->connectionName,
            'queue' => method_exists($job, 'getQueue') ? $job->getQueue() : null,
            'job' => $job->resolveName(),
            'payload' => method_exists($job, 'getRawBody') ? $job->getRawBody() : null,
            'exception_class' => $exception::class,
            'exception_message' => $this->message($exception),
            'exception_preview' => $this->preview($exception),
            'attempts' => method_exists($job, 'attempts') ? (int) $job->attempts() : 1,
            'failed_at' => now(),
        ]);

        $this->alerts->inspect($failure);

        return $failure;
    }

    protected function uuidFor(object $job): ?string
    {
        if (method_exists($job, 'uuid')) {
            try {
                return $job->uuid();
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }

    protected function message(Throwable $exception): string
    {
        $message = trim($exception->getMessage());

        return $message === '' ? $exception::class : Str::limit($message, 1000);
    }

    /**
     * The first frames of the stack, without the vendor noise at the top.
     */
    protected function preview(Throwable $exception): string
    {
        $lines = preg_split('/\R/', $exception->getTraceAsString()) ?: [];

        $frames = array_values(array_filter($lines, function (string $line) {
            return ! str_contains($line, '/vendor/');
        }));

        return implode("\n", array_slice($frames, 0, 12));
    }
}
