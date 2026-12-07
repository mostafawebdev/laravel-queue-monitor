# Nightshift

A queue monitor for Laravel: every failed job in one place, with the reason it failed, the payload
that failed, a retry button that puts that payload back where it came from, and an alerting hook for
the failures that keep happening.

The interesting part is not the table. It is that a failure record survives the queue, so a job that
died at 3am can be read, retried and reasoned about at 9am without opening the server.

![Failed jobs, with open and retried counts](docs/screenshots/01-failures.png)

## What it does

- **Records the failure, not just the exception.** Job class, connection, queue, attempt count,
  exception class, message, and the application frames of the stack with the vendor noise dropped.
- **Retries through Laravel's own failed-job provider.** The retry button finds the original payload
  in `failed_jobs`, forgets it there, and pushes it back onto the connection and queue it came from.
  Whatever `queue:retry` does, this does.
- **Says when a retry is impossible.** If the payload has already been pruned or the driver never
  kept one, the button reports that instead of pretending to work.
- **Alerts on a burst, not on every failure.** When one job class fails three times inside fifteen
  minutes, the bound `AlertChannel` is called once for that burst, then stays quiet until the window
  moves past it. The default channel writes a warning to the log; binding your own sends Slack,
  email or a pager.
- **Prunes on a schedule.** `php artisan queue-monitor:prune` deletes records past the retention
  window, with `--days` to override it.
- **A detail page worth reading.** The message, the frames that belong to your app, the full payload
  as pretty JSON, retry count, when it was last retried, and whether an alert went out.

| Failure detail | 
| --- |
| ![Failure detail](docs/screenshots/02-failure-detail.png) |

## Stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 13 (PHP 8.3+) |
| Package | `packages/laravel-queue-monitor`, installed into the demo app through a Composer path repository |
| Views | Blade, one hand-written stylesheet in `public/css/app.css` |
| Database | SQLite by default, MySQL/Postgres by changing `.env` |
| Tests | PHPUnit 12, 19 tests, 51 assertions |

No npm, no Vite, no compiled assets.

## Requirements

- PHP 8.3 or newer with `pdo_sqlite`, `mbstring`, `dom`, `fileinfo`
- Composer 2

## Run it locally

```bash
git clone <this-repo> nightshift && cd nightshift
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Then open http://127.0.0.1:8000. The seeder writes ten invented failures across four queues and also
inserts matching rows into `failed_jobs`, so the retry buttons on this demo do something real:

```bash
php artisan queue:work --once   # the job you just retried runs and logs a line
tail -n 20 storage/logs/laravel.log
```

## How it is put together

The package is a normal Laravel package with its own `composer.json`, service provider, config,
migration, routes and views:

```
packages/laravel-queue-monitor/
├── config/queue-monitor.php          # path, middleware, retention, alert thresholds
├── database/migrations/              # queue_monitor_failures
├── resources/views/                  # dashboard, detail
├── routes/web.php
└── src/
    ├── Support/FailureRecorder.php   # JobFailed event -> row
    ├── Support/AlertGate.php         # burst detection
    ├── Models/FailedJob.php          # scopes, retry, resolve
    └── Http/Controllers/             # the dashboard
```

The demo app requires it with a path repository (`"symlink": true`), so editing
`packages/laravel-queue-monitor/src` is live in the running app. To use it in your own project,
copy the directory into your `packages/` folder and require it the same way, or point the path
repository at wherever you keep it.

## Using it in an app

```php
// config/queue-monitor.php
'path' => 'queue-monitor',
'middleware' => ['web', 'auth'],
'retention_days' => 30,
'alerts' => [
    'enabled' => true,
    'after_failures' => 3,
    'within_minutes' => 15,
],
```

Bind your own alert channel:

```php
use Mostafawebdev\QueueMonitor\Contracts\AlertChannel;
use Mostafawebdev\QueueMonitor\Events\RepeatedFailures;

class SlackAlert implements AlertChannel
{
    public function send(RepeatedFailures $event): void
    {
        // $event->summary() is a sentence you can post as-is
    }
}

// AppServiceProvider::register()
$this->app->singleton(AlertChannel::class, SlackAlert::class);
```

Schedule the prune:

```php
// routes/console.php
Schedule::command('queue-monitor:prune')->daily();
```

## Tests

```bash
php artisan test
```

19 tests, 51 assertions, in-memory SQLite, no queue worker needed.

| File | Covers |
| --- | --- |
| `FailureRecorderTest` | What gets recorded, duplicate suppression by uuid, vendor frames dropped, empty message fallback |
| `RetryTest` | Payload back on the queue, `failed_jobs` row forgotten, record marked retried, missing payload refused, retry-all skipping handled failures |
| `AlertTest` | One alert per burst, nothing below the threshold, old failures ignored, alerts switched off |
| `PruneTest` | Retention window, `--days` override |
| `DashboardTest` | Newest first, queue filter, search, open-only filter, detail page |

The retry tests assert against the real `jobs` table after the push, not a mock, so they fail if the
provider call or the connection/queue it uses ever changes.

## Decisions worth arguing about

- **A second table instead of reading `failed_jobs`.** Laravel's table holds the payload and the
  exception, but not what you want to show: no attempt count you can trust over time, no retry
  history, no "someone has handled this", and the exception column is one blob. Two tables, one
  join by uuid, and the dashboard stays cheap.
- **Retry goes through the failer, not a re-dispatch.** Re-dispatching a reconstructed job would run
  a *new* instance with *new* constructor arguments. The original payload is the actual work that
  failed, so it is what should run again.
- **Alerts fire on bursts and then go quiet.** Per-failure alerting turns one broken dependency into
  a hundred messages and trains everyone to ignore them. The cost is that a job failing once an hour
  forever never alerts; a "first failure in N hours" rule would cover that and is not implemented.
- **Vendor frames are dropped from the preview.** The useful part of a stack for the person reading
  the page is the four frames in their own code. The full stack is still in `failed_jobs` when you
  need it.
- **Routes ship with `web` only.** A monitoring page that is open by default is a liability. The
  config makes the middleware explicit so nobody deploys it thinking it is protected.

## If this went to production

Put auth and a rate limit on the routes, move the alert channel to a queued notification, add
per-job grouping so a hundred instances of the same class collapse into one row, keep the payload
out of the list query, and prune `failed_jobs` alongside the monitor table so the two never disagree.

## License

MIT. See [LICENSE](LICENSE).
