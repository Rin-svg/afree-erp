<?php

/**
 * Worker process for PostgresConcurrencyTest: takes document numbers in
 * separate transactions, rolling back some of them on purpose.
 *
 * Usage: php number_worker.php <organization-id> <worker-name> <iterations> <rollback-every>
 */

declare(strict_types=1);

use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$arguments = $_SERVER['argv'] ?? null;
if (! is_array($arguments) || count($arguments) !== 5) {
    throw new RuntimeException('Expected organization id, worker name, iteration count, and rollback interval.');
}

$organizationId = $arguments[1] ?? null;
$worker = $arguments[2] ?? null;
$iterations = $arguments[3] ?? null;
$rollbackEvery = $arguments[4] ?? null;
if (! is_string($organizationId) || ! is_string($worker) || ! is_string($iterations) || ! is_string($rollbackEvery)) {
    throw new RuntimeException('Worker arguments must be strings.');
}

$app->make(OrganizationContext::class)->set($organizationId);
$numberer = $app->make(DocumentNumberer::class);
$sequence = new SequenceDefinition('billing.invoice', 'FAC', SequenceReset::Yearly);
$date = new DateTimeImmutable('2026-06-01');

for ($i = 1; $i <= (int) $iterations; $i++) {
    try {
        DB::transaction(static function () use ($numberer, $sequence, $date, $worker, $i, $rollbackEvery): void {
            $number = $numberer->next($sequence, $date);
            DB::table('test_numbered_documents')->insert(['number' => $number, 'worker' => $worker]);
            // Hold the lock a little so workers really contend for it.
            usleep(random_int(0, 3000));

            if ($i % (int) $rollbackEvery === 0) {
                throw new RuntimeException('simulated failure after numbering');
            }
        });
    } catch (RuntimeException) {
        // The document and its number are rolled back together.
    }
}
