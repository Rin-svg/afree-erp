<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Test de concurrence des réservations : plusieurs commandes demandent au
 * même moment plus que le stock disponible. Le verrou sur la ligne de stock
 * (lockForUpdate) garantit qu'une seule réservation est confirmée et que la
 * quantité réservée ne dépasse jamais le stock.
 *
 * Comme PostgresConcurrencyTest, il tourne sur PostgreSQL réel (CI) et il est
 * ignoré sur SQLite, qui sérialise toutes les écritures et ne prouve rien.
 */
#[Group('concurrency')]
final class InventoryReservationConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    private const string PRODUCT = '01900000-0000-7000-8000-000000000701';

    private const string WAREHOUSE = '01900000-0000-7000-8000-000000000702';

    private string $organization;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Row-level locking is only verified on PostgreSQL.');
        }

        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);

        $this->organization = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $this->organization,
            'name' => 'Acme',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('inventory_warehouses')->insert([
            'id' => self::WAREHOUSE,
            'organization_id' => $this->organization,
            'code' => 'DLA-01',
            'name' => 'Dépôt Douala',
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('inventory_stock_levels')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->organization,
            'warehouse_id' => self::WAREHOUSE,
            'product_id' => self::PRODUCT,
            'quantity_on_hand' => '10.000',
            'quantity_reserved' => '0.000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_concurrent_orders_cannot_reserve_more_than_the_stock(): void
    {
        $workers = 5;
        $processes = [];

        for ($worker = 1; $worker <= $workers; $worker++) {
            $process = new Process(
                [
                    ...$this->phpCommand(),
                    base_path('tests/Concurrency/reservation_worker.php'),
                    $this->organization,
                    self::WAREHOUSE,
                    self::PRODUCT,
                    (string) Str::uuid(),
                    (string) Str::uuid(),
                    '6.000',
                ],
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

        $this->assertSame(1, DB::table('inventory_reservations')->where('status', 'confirmed')->count());
        $this->assertSame($workers - 1, DB::table('inventory_reservations')->where('status', 'refused')->count());
        $this->assertSame(6.0, (float) DB::table('inventory_stock_levels')
            ->where('organization_id', $this->organization)
            ->where('product_id', self::PRODUCT)
            ->value('quantity_reserved'));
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
