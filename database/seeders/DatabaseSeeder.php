<?php

namespace Database\Seeders;

use App\Jobs\GenerateMonthlyReport;
use App\Jobs\ImportSupplierCatalogue;
use App\Jobs\SendReceiptEmail;
use App\Jobs\SyncInvoiceToAccounting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mostafawebdev\QueueMonitor\Models\FailedJob;

/**
 * Fictional failures so every screen has something in it.
 *
 * The rows are also written to Laravel's own `failed_jobs` table with a real
 * serialized payload, which is why the Retry button on this demo actually
 * puts a working job back on the queue.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        FailedJob::query()->delete();
        DB::table('failed_jobs')->delete();

        foreach ($this->fixtures() as $fixture) {
            $uuid = (string) Str::uuid();
            $failedAt = now()->subMinutes($fixture['minutes_ago']);
            $exception = $fixture['exception'].': '.$fixture['message'];

            DB::table('failed_jobs')->insert([
                'uuid' => $uuid,
                'connection' => 'database',
                'queue' => $fixture['queue'],
                'payload' => $this->payloadFor($fixture['job'], $uuid),
                'exception' => $exception."\n#0 /app/app/Services/Billing.php(58): handle()\n#1 {main}",
                'failed_at' => $failedAt,
            ]);

            FailedJob::create([
                'uuid' => $uuid,
                'connection' => 'database',
                'queue' => $fixture['queue'],
                'job' => $fixture['job']::class,
                'payload' => $this->payloadFor($fixture['job'], $uuid),
                'exception_class' => $fixture['exception'],
                'exception_message' => $fixture['message'],
                'exception_preview' => $fixture['preview'],
                'attempts' => $fixture['attempts'],
                'failed_at' => $failedAt,
                'retry_count' => $fixture['retries'] ?? 0,
                'last_retried_at' => isset($fixture['retries']) ? $failedAt->copy()->addMinutes(4) : null,
                'resolved_at' => ($fixture['resolved'] ?? false) ? $failedAt->copy()->addMinutes(6) : null,
                'resolved_reason' => ($fixture['resolved'] ?? false) ? 'retried' : null,
                'alerted_at' => ($fixture['alerted'] ?? false) ? $failedAt->copy()->addMinutes(1) : null,
            ]);
        }
    }

    protected function payloadFor(object $job, string $uuid): string
    {
        return json_encode([
            'uuid' => $uuid,
            'displayName' => $job::class,
            'job' => 'Illuminate\Queue\CallQueuedHandler@call',
            'maxTries' => null,
            'maxExceptions' => null,
            'failOnTimeout' => false,
            'backoff' => null,
            'timeout' => null,
            'retryUntil' => null,
            'data' => [
                'commandName' => $job::class,
                'command' => serialize(clone $job),
            ],
        ], JSON_UNESCAPED_SLASHES);
    }

    protected function fixtures(): array
    {
        return [
            [
                'job' => new SyncInvoiceToAccounting(1041, 'INV-1041'),
                'queue' => 'default',
                'exception' => 'Illuminate\Http\Client\ConnectionException',
                'message' => 'cURL error 28: Operation timed out after 10000 milliseconds (see https://curl.se/libcurl/c/libcurl-errors.html) for https://api.ledger.example/v1/invoices',
                'preview' => "#0 /app/app/Services/Billing.php(58): Illuminate\\Http\\Client\\PendingRequest->post()\n#1 /app/app/Jobs/SyncInvoiceToAccounting.php(24): App\\Services\\Billing->push()\n#2 {main}",
                'attempts' => 3,
                'minutes_ago' => 12,
                'alerted' => true,
            ],
            [
                'job' => new SyncInvoiceToAccounting(1039, 'INV-1039'),
                'queue' => 'default',
                'exception' => 'Illuminate\Http\Client\ConnectionException',
                'message' => 'cURL error 28: Operation timed out after 10000 milliseconds for https://api.ledger.example/v1/invoices',
                'preview' => "#0 /app/app/Services/Billing.php(58): Illuminate\\Http\\Client\\PendingRequest->post()\n#1 {main}",
                'attempts' => 3,
                'minutes_ago' => 46,
                'alerted' => true,
            ],
            [
                'job' => new SendReceiptEmail('buyer@example.com', 'R-2291'),
                'queue' => 'mail',
                'exception' => 'Symfony\Component\Mailer\Exception\TransportException',
                'message' => 'Connection could not be established with host "smtp.example.com:587": stream_socket_client(): Unable to connect (Connection refused)',
                'preview' => "#0 /app/vendor/symfony/mailer/Transport/Smtp/SmtpTransport.php(158): start()\n#1 /app/app/Jobs/SendReceiptEmail.php(31): send()\n#2 {main}",
                'attempts' => 3,
                'minutes_ago' => 95,
            ],
            [
                'job' => new ImportSupplierCatalogue('northwind', 'catalogue-2026-12.csv'),
                'queue' => 'imports',
                'exception' => 'League\Csv\InvalidArgument',
                'message' => 'The delimiter must be a single character, "" given. Check the header row of catalogue-2026-12.csv.',
                'preview' => "#0 /app/app/Services/CatalogueImporter.php(44): League\\Csv\\Reader->setDelimiter()\n#1 /app/app/Jobs/ImportSupplierCatalogue.php(27): App\\Services\\CatalogueImporter->read()\n#2 {main}",
                'attempts' => 1,
                'minutes_ago' => 168,
            ],
            [
                'job' => new GenerateMonthlyReport('2026-11'),
                'queue' => 'reports',
                'exception' => 'RuntimeException',
                'message' => 'Report period 2026-11 is still open; refusing to freeze a moving month.',
                'preview' => "#0 /app/app/Services/Reports.php(91): assert()\n#1 /app/app/Jobs/GenerateMonthlyReport.php(22): build()\n#2 {main}",
                'attempts' => 1,
                'minutes_ago' => 240,
                'resolved' => true,
            ],
            [
                'job' => new SendReceiptEmail('sam.turner@example.net', 'R-2288'),
                'queue' => 'mail',
                'exception' => 'Symfony\Component\Mailer\Exception\TransportException',
                'message' => 'Connection could not be established with host "smtp.example.com:587": Connection refused',
                'preview' => "#0 /app/app/Jobs/SendReceiptEmail.php(31): send()\n#1 {main}",
                'attempts' => 3,
                'minutes_ago' => 300,
                'retries' => 1,
                'resolved' => true,
            ],
            [
                'job' => new SyncInvoiceToAccounting(1027, 'INV-1027'),
                'queue' => 'default',
                'exception' => 'Illuminate\Database\QueryException',
                'message' => 'SQLSTATE[23000]: Integrity constraint violation: 19 UNIQUE constraint failed: invoices.reference (Connection: sqlite, SQL: insert into "invoices" ...)',
                'preview' => "#0 /app/app/Services/Billing.php(64): insert()\n#1 /app/app/Jobs/SyncInvoiceToAccounting.php(24): push()\n#2 {main}",
                'attempts' => 2,
                'minutes_ago' => 430,
                'resolved' => true,
            ],
            [
                'job' => new ImportSupplierCatalogue('baltic-tools', 'prices-week-49.csv'),
                'queue' => 'imports',
                'exception' => 'Illuminate\Http\Client\RequestException',
                'message' => 'HTTP request returned status code 503: Service Unavailable (https://feeds.baltictools.example/prices-week-49.csv)',
                'preview' => "#0 /app/app/Services/CatalogueImporter.php(31): throw()\n#1 {main}",
                'attempts' => 3,
                'minutes_ago' => 610,
                'retries' => 2,
                'resolved' => true,
            ],
            [
                'job' => new GenerateMonthlyReport('2026-10'),
                'queue' => 'reports',
                'exception' => 'RuntimeException',
                'message' => 'Report period 2026-10 is still open; refusing to freeze a moving month.',
                'preview' => "#0 /app/app/Services/Reports.php(91): assert()\n#1 {main}",
                'attempts' => 1,
                'minutes_ago' => 1500,
                'resolved' => true,
            ],
            [
                'job' => new SendReceiptEmail('ops@example.org', 'R-2274'),
                'queue' => 'mail',
                'exception' => 'Symfony\Component\Mailer\Exception\TransportException',
                'message' => 'Connection could not be established with host "smtp.example.com:587": Connection refused',
                'preview' => "#0 /app/app/Jobs/SendReceiptEmail.php(31): send()\n#1 {main}",
                'attempts' => 3,
                'minutes_ago' => 2100,
                'resolved' => true,
            ],
        ];
    }
}
