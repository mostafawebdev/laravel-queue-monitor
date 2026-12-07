<?php

namespace Mostafawebdev\QueueMonitor\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One recorded queue failure.
 *
 * Retrying goes through Laravel's own failed-job provider rather than a
 * hand-rolled push, so whatever the queue driver does for `queue:retry` is
 * exactly what the button does.
 */
class FailedJob extends Model
{
    protected $table = 'queue_monitor_failures';

    protected $guarded = [];

    protected $casts = [
        'failed_at' => 'datetime',
        'last_retried_at' => 'datetime',
        'resolved_at' => 'datetime',
        'alerted_at' => 'datetime',
        'attempts' => 'integer',
        'retry_count' => 'integer',
    ];

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }

    public function scopeForQueue(Builder $query, string $queue): Builder
    {
        return $query->where('queue', $queue);
    }

    public function scopeForJob(Builder $query, string $job): Builder
    {
        return $query->where('job', $job);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function (Builder $inner) use ($term) {
            $inner->where('exception_message', 'like', "%{$term}%")
                ->orWhere('exception_class', 'like', "%{$term}%")
                ->orWhere('job', 'like', "%{$term}%");
        });
    }

    public function isResolved(): bool
    {
        return $this->resolved_at !== null;
    }

    public function shortJob(): string
    {
        $parts = explode('\\', $this->job);

        return end($parts);
    }

    public function shortException(): string
    {
        $parts = explode('\\', $this->exception_class);

        return end($parts);
    }

    public function payloadArray(): array
    {
        $decoded = json_decode((string) $this->payload, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Put the original job back on the queue, then mark this record resolved.
     * Returns false when the payload is no longer in `failed_jobs` (pruned,
     * or the queue driver does not keep failed rows).
     */
    public function retry(): bool
    {
        $failer = app('queue.failer');
        $failed = $failer->find($this->uuid);

        if (! $failed) {
            return false;
        }

        $failer->forget($this->uuid);

        app('queue')->connection($failed->connection)->pushRaw($failed->payload, $failed->queue);

        $this->forceFill([
            'retry_count' => $this->retry_count + 1,
            'last_retried_at' => now(),
            'resolved_at' => now(),
            'resolved_reason' => 'retried',
        ])->save();

        return true;
    }

    public function resolve(string $reason = 'manual'): void
    {
        $this->forceFill(['resolved_at' => now(), 'resolved_reason' => $reason])->save();
    }

    /**
     * True when Laravel's own failed-job table exists, which is what the retry
     * button needs. A sync or redis setup may keep failures elsewhere.
     */
    public static function canRetry(): bool
    {
        $table = config('queue.failed.table', 'failed_jobs');

        return Schema::hasTable($table) && DB::table($table)->exists();
    }
}
