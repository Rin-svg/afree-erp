<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Base\Contracts\Observability\CorrelationContext;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Events\ModuleSubscriptions;
use Afree\Base\Events\Outbox\OutboxRelay;
use Afree\Base\Events\Outbox\OutboxSettings;
use Afree\Base\Numbering\LockingDocumentNumberer;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;
use Tests\Fixtures\ProbeRecorded;
use Tests\TestCase;

/**
 * Proves the locking behaviour that SQLite cannot show: these tests only run
 * against PostgreSQL (as in CI) and use committed data, a second connection
 * and separate PHP processes.
 */
#[Group('concurrency')]
final class PostgresConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    private string $organization;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Row-level locking is only verified on PostgreSQL.');
        }

        config(['database.connections.pgsql_concurrent' => config('database.connections.pgsql')]);
        $this->organization = (string) Str::uuid();
        $this->app->make(OrganizationContext::class)->set($this->organization);
    }

    public function test_a_second_transaction_waits_for_the_counter_and_reuses_a_rolled_back_number(): void
    {
        $invoices = new SequenceDefinition('billing.invoice', 'FAC', SequenceReset::Yearly);
        $date = new DateTimeImmutable('2026-06-01');
        $other = $this->secondConnection();
        $otherNumberer = new LockingDocumentNumberer($other, $this->app->make(OrganizationContext::class));

        DB::beginTransaction();
        $this->assertSame('FAC-2026-00001', $this->app->make(DocumentNumberer::class)->next($invoices, $date));

        $other->beginTransaction();
        $other->statement("SET LOCAL lock_timeout = '300ms'");

        try {
            $otherNumberer->next($invoices, $date);
            $this->fail('The second transaction should wait for the locked counter.');
        } catch (QueryException $exception) {
            $this->assertSame('55P03', $exception->getCode(), 'Expected lock_not_available.');
        } finally {
            $other->rollBack();
        }

        DB::rollBack();

        $other->beginTransaction();
        $this->assertSame('FAC-2026-00001', $otherNumberer->next($invoices, $date), 'The rolled back number is reused.');
        $other->commit();
    }

    public function test_concurrent_processes_get_unique_and_contiguous_numbers(): void
    {
        Schema::create('test_numbered_documents', function (Blueprint $table): void {
            $table->string('number')->primary();
            $table->string('worker');
        });

        $workers = 4;
        $iterations = 15;
        $rollbackEvery = 4;
        $processes = [];

        for ($worker = 1; $worker <= $workers; $worker++) {
            $process = new Process(
                [...$this->phpCommand(), base_path('tests/Concurrency/number_worker.php'), $this->organization, "w{$worker}", (string) $iterations, (string) $rollbackEvery],
                base_path(),
                $this->databaseEnvironment(),
                timeout: 120,
            );
            $process->start();
            $processes[] = $process;
        }

        foreach ($processes as $process) {
            $process->wait();
            $this->assertTrue($process->isSuccessful(), $process->getErrorOutput().$process->getOutput());
        }

        $committed = $workers * ($iterations - intdiv($iterations, $rollbackEvery));
        $numbers = DB::table('test_numbered_documents')->orderBy('number')->pluck('number')->all();
        $expected = array_map(
            static fn (int $n): string => sprintf('FAC-2026-%05d', $n),
            range(1, $committed),
        );

        $this->assertSame($expected, $numbers, 'Numbers must be unique and without gaps.');
        $this->assertSame($committed, (int) DB::table('base_document_sequences')
            ->where('organization_id', $this->organization)
            ->value('last_number'));
        $this->assertCount($workers, DB::table('test_numbered_documents')->distinct()->pluck('worker'));

        Schema::drop('test_numbered_documents');
    }

    public function test_relays_skip_messages_locked_by_another_relay_instead_of_waiting(): void
    {
        $publisher = $this->app->make(EventPublisher::class);
        $first = $publisher->publish(new ProbeRecorded('probe-1', 'ready'));
        $this->travel(1)->seconds();
        $second = $publisher->publish(new ProbeRecorded('probe-2', 'ready'));

        $delivered = [];
        Event::listen('demo.probe_recorded.v1', static function (EventEnvelope $envelope) use (&$delivered): void {
            $delivered[] = $envelope->messageId;
        });

        $other = $this->secondConnection();
        $otherRelay = new OutboxRelay(
            $other,
            $this->app->make('events'),
            $this->app->make(OrganizationContext::class),
            $this->app->make(CorrelationContext::class),
            new OutboxSettings,
            $this->app->make(ModuleSubscriptions::class),
            $this->app,
        );

        // Another relay holds the first message.
        DB::beginTransaction();
        DB::table('base_outbox')->where('id', $first)->lockForUpdate()->first();
        $other->statement("SET lock_timeout = '2s'");

        $report = $otherRelay->relay();

        DB::commit();

        $this->assertSame(1, $report->published);
        $this->assertSame([$second], $delivered);
        $this->assertSame('pending', DB::table('base_outbox')->where('id', $first)->value('status'));
    }

    private function secondConnection(): Connection
    {
        $connection = DB::connection('pgsql_concurrent');
        $this->assertNotSame(DB::connection()->getPdo(), $connection->getPdo());

        return $connection;
    }

    /**
     * @return list<string>
     */
    private function phpCommand(): array
    {
        $probe = new Process([PHP_BINARY, '-r', 'exit(extension_loaded("pdo_pgsql") ? 0 : 1);']);
        $probe->run();

        return $probe->isSuccessful() ? [PHP_BINARY] : [PHP_BINARY, '-d', 'extension=pdo_pgsql'];
    }

    /**
     * @return array<string, string>
     */
    private function databaseEnvironment(): array
    {
        /** @var array<string, mixed> $pgsql */
        $pgsql = config('database.connections.pgsql');

        return [
            'APP_ENV' => 'testing',
            'APP_KEY' => (string) config('app.key'),
            'DB_CONNECTION' => 'pgsql',
            'DB_HOST' => (string) $pgsql['host'],
            'DB_PORT' => (string) $pgsql['port'],
            'DB_DATABASE' => (string) $pgsql['database'],
            'DB_USERNAME' => (string) $pgsql['username'],
            'DB_PASSWORD' => (string) $pgsql['password'],
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
        ];
    }
}
