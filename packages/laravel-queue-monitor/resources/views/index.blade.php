@extends('queue-monitor::layout')

@section('title', 'Failures')

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">Queue monitor</p>
            <h1>Failed jobs</h1>
            <p class="lede">{{ $failures->total() }} recorded failure(s), newest first. Retry pushes the original payload back onto its queue.</p>
        </div>
        <form method="post" action="{{ route('queue-monitor.retry-all', ['queue' => $filters['queue']]) }}">
            @csrf
            <button class="btn" type="submit" @disabled($stats['open'] === 0)>Retry all open</button>
        </form>
    </div>

    <section class="stats">
        <div class="stat">
            <span class="num">{{ $stats['open'] }}</span>
            <span class="label">Open</span>
        </div>
        <div class="stat">
            <span class="num">{{ $stats['day'] }}</span>
            <span class="label">Last 24 hours</span>
        </div>
        <div class="stat">
            <span class="num">{{ $stats['retried'] }}</span>
            <span class="label">Retried</span>
        </div>
        <div class="stat">
            <span class="num">{{ $stats['queues'] }}</span>
            <span class="label">Queues</span>
        </div>
    </section>

    <form class="filters" method="get" action="{{ route('queue-monitor.index') }}">
        <label>
            <span>Queue</span>
            <select name="queue">
                <option value="">All queues</option>
                @foreach ($queues as $queue)
                    <option value="{{ $queue }}" @selected($filters['queue'] === $queue)>{{ $queue }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Job</span>
            <select name="job">
                <option value="">All jobs</option>
                @foreach ($jobs as $job)
                    <option value="{{ $job }}" @selected($filters['job'] === $job)>{{ class_basename($job) }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>State</span>
            <select name="state">
                <option value="">Everything</option>
                <option value="open" @selected($filters['state'] === 'open')>Open</option>
                <option value="resolved" @selected($filters['state'] === 'resolved')>Resolved</option>
            </select>
        </label>
        <label class="grow">
            <span>Search</span>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Exception text or job name">
        </label>
        <button class="btn btn-dark" type="submit">Filter</button>
    </form>

    <div class="card table-card">
        <table>
            <thead>
                <tr>
                    <th>Failed</th>
                    <th>Job</th>
                    <th>Queue</th>
                    <th>Reason</th>
                    <th>Attempts</th>
                    <th>State</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($failures as $failure)
                <tr>
                    <td class="nowrap">
                        <a class="strong" href="{{ route('queue-monitor.show', $failure) }}">{{ $failure->failed_at->format('d M') }}</a>
                        <span class="dim">{{ $failure->failed_at->format('H:i') }}</span>
                    </td>
                    <td>
                        <a class="strong" href="{{ route('queue-monitor.show', $failure) }}">{{ $failure->shortJob() }}</a>
                        <span class="dim">{{ $failure->retry_count > 0 ? $failure->retry_count.' retry' : 'no retry' }}</span>
                    </td>
                    <td><span class="chip">{{ $failure->queue ?? 'default' }}</span></td>
                    <td class="reason">
                        <span class="strong">{{ $failure->shortException() }}</span>
                        <span class="dim">{{ \Illuminate\Support\Str::limit($failure->exception_message, 88) }}</span>
                    </td>
                    <td class="num-cell">{{ $failure->attempts }}</td>
                    <td>
                        @if ($failure->isResolved())
                            <span class="pill pill-done">{{ $failure->resolved_reason === 'retried' ? 'Retried' : 'Handled' }}</span>
                        @else
                            <span class="pill pill-open">Open</span>
                        @endif
                    </td>
                    <td class="actions">
                        @if ($failure->isResolved())
                            <a class="btn btn-small btn-quiet" href="{{ route('queue-monitor.show', $failure) }}">View</a>
                        @else
                            <form method="post" action="{{ route('queue-monitor.retry', $failure) }}">
                                @csrf
                                <button class="btn btn-small" type="submit">Retry</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty">Nothing has failed with these filters. Good news, or a quiet worker.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="pager">
        {{ $failures->links() }}
    </div>
@endsection
