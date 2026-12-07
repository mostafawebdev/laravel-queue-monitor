@extends('queue-monitor::layout')

@section('title', $failure->shortJob())

@section('content')
    <p class="crumbs"><a href="{{ route('queue-monitor.index') }}">Failures</a> / {{ $failure->shortJob() }}</p>

    <div class="page-head">
        <div>
            <p class="eyebrow">{{ $failure->queue ?? 'default' }} queue · attempt {{ $failure->attempts }}</p>
            <h1>{{ $failure->shortJob() }}</h1>
            <p class="lede">{{ $failure->exception_class }}</p>
        </div>
        <div class="head-actions">
            <form method="post" action="{{ route('queue-monitor.retry', $failure) }}">
                @csrf
                <button class="btn btn-dark" type="submit">Retry job</button>
            </form>
            @unless ($failure->isResolved())
                <form method="post" action="{{ route('queue-monitor.resolve', $failure) }}">
                    @csrf
                    <button class="btn" type="submit">Mark handled</button>
                </form>
            @endunless
        </div>
    </div>

    <div class="card">
        <h2>Why it failed</h2>
        <pre class="code">{{ $failure->exception_message }}</pre>
    </div>

    <div class="split">
        <div class="card">
            <h2>Stack, application frames only</h2>
            <pre class="code small">{{ $failure->exception_preview ?: 'No frames recorded.' }}</pre>
        </div>
        <div class="card">
            <h2>Record</h2>
            <dl class="meta">
                <div><dt>Connection</dt><dd>{{ $failure->connection ?? '—' }}</dd></div>
                <div><dt>Queue</dt><dd>{{ $failure->queue ?? 'default' }}</dd></div>
                <div><dt>Job</dt><dd class="wrap-any">{{ $failure->job }}</dd></div>
                <div><dt>Failed at</dt><dd>{{ $failure->failed_at->format('D d M Y, H:i') }}</dd></div>
                <div><dt>Retries</dt><dd>{{ $failure->retry_count }}@if ($failure->last_retried_at) · last {{ $failure->last_retried_at->diffForHumans() }}@endif</dd></div>
                <div><dt>State</dt><dd>{{ $failure->isResolved() ? ucfirst($failure->resolved_reason ?? 'handled') : 'Open' }}</dd></div>
                <div><dt>Alerted</dt><dd>{{ $failure->alerted_at ? $failure->alerted_at->diffForHumans() : 'not yet' }}</dd></div>
            </dl>
        </div>
    </div>

    <div class="card">
        <h2>Payload</h2>
        <p class="hint">What went onto the queue, as Laravel stored it. Retry sends this back unchanged.</p>
        <pre class="code small">{{ json_encode($failure->payloadArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: 'Payload was not stored for this record.' }}</pre>
    </div>
@endsection
