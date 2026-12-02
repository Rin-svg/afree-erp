<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\NumberingRequiresTransaction;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Base\Contracts\Organizations\MissingOrganizationContext;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Uses DatabaseMigrations rather than RefreshDatabase: the numberer must be
 * observed with real commits and rollbacks, outside a wrapping transaction.
 */
final class DocumentNumberingTest extends TestCase
{
    use DatabaseMigrations;

    private DocumentNumberer $numberer;

    private OrganizationContext $organizations;

    private SequenceDefinition $invoices;

    protected function setUp(): void
    {
        parent::setUp();

        $this->numberer = $this->app->make(DocumentNumberer::class);
        $this->organizations = $this->app->make(OrganizationContext::class);
        $this->organizations->set((string) Str::uuid());
        $this->invoices = new SequenceDefinition('billing.invoice', 'FAC', SequenceReset::Yearly);
    }

    public function test_numbers_follow_each_other_within_a_period(): void
    {
        $date = new DateTimeImmutable('2026-03-15');

        $numbers = [];
        for ($i = 0; $i < 3; $i++) {
            $numbers[] = DB::transaction(fn (): string => $this->numberer->next($this->invoices, $date));
        }

        $this->assertSame(['FAC-2026-00001', 'FAC-2026-00002', 'FAC-2026-00003'], $numbers);
    }

    public function test_a_rolled_back_document_gives_its_number_back(): void
    {
        $date = new DateTimeImmutable('2026-03-15');
        DB::transaction(fn (): string => $this->numberer->next($this->invoices, $date));

        try {
            DB::transaction(function () use ($date): void {
                $this->assertSame('FAC-2026-00002', $this->numberer->next($this->invoices, $date));

                throw new RuntimeException('invoice validation failed');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(
            'FAC-2026-00002',
            DB::transaction(fn (): string => $this->numberer->next($this->invoices, $date)),
            'The number of the rolled back invoice must be reused: no gap.',
        );
    }

    public function test_numbers_cannot_be_taken_outside_a_transaction(): void
    {
        $this->expectException(NumberingRequiresTransaction::class);

        $this->numberer->next($this->invoices);
    }

    public function test_numbers_require_an_organization(): void
    {
        $this->organizations->set(null);

        $this->expectException(MissingOrganizationContext::class);
        DB::transaction(fn (): string => $this->numberer->next($this->invoices));
    }

    public function test_each_organization_has_its_own_counter(): void
    {
        $date = new DateTimeImmutable('2026-03-15');
        $other = (string) Str::uuid();

        $first = DB::transaction(fn (): string => $this->numberer->next($this->invoices, $date));
        $otherFirst = $this->organizations->runAs(
            $other,
            fn (): string => DB::transaction(fn (): string => $this->numberer->next($this->invoices, $date)),
        );
        $second = DB::transaction(fn (): string => $this->numberer->next($this->invoices, $date));

        $this->assertSame(['FAC-2026-00001', 'FAC-2026-00001', 'FAC-2026-00002'], [$first, $otherFirst, $second]);
    }

    public function test_sequences_are_independent(): void
    {
        $date = new DateTimeImmutable('2026-03-15');
        $credits = new SequenceDefinition('billing.credit_note', 'AV', SequenceReset::Yearly, padding: 4);

        DB::transaction(fn (): string => $this->numberer->next($this->invoices, $date));

        $this->assertSame('AV-2026-0001', DB::transaction(fn (): string => $this->numberer->next($credits, $date)));
    }

    /**
     * @return iterable<string, array{SequenceReset, string, string, string, string}>
     */
    public static function resets(): iterable
    {
        yield 'yearly restarts on January 1st' => [SequenceReset::Yearly, '2026-12-31', '2027-01-01', 'X-2026-00002', 'X-2027-00001'];
        yield 'monthly restarts every month' => [SequenceReset::Monthly, '2026-11-30', '2026-12-01', 'X-202611-00002', 'X-202612-00001'];
        yield 'never keeps counting' => [SequenceReset::Never, '2026-12-31', '2027-01-01', 'X-00002', 'X-00003'];
    }

    #[DataProvider('resets')]
    public function test_counters_restart_according_to_the_reset_policy(
        SequenceReset $reset,
        string $firstDate,
        string $secondDate,
        string $expectedSecond,
        string $expectedThird,
    ): void {
        $sequence = new SequenceDefinition('sales.order', 'X', $reset);

        DB::transaction(fn (): string => $this->numberer->next($sequence, new DateTimeImmutable($firstDate)));
        $second = DB::transaction(fn (): string => $this->numberer->next($sequence, new DateTimeImmutable($firstDate)));
        $third = DB::transaction(fn (): string => $this->numberer->next($sequence, new DateTimeImmutable($secondDate)));

        $this->assertSame([$expectedSecond, $expectedThird], [$second, $third]);
    }

    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function invalidDefinitions(): iterable
    {
        yield 'key without module' => ['invoice', 'FAC', 5];
        yield 'lower-case prefix' => ['billing.invoice', 'fac', 5];
        yield 'prefix with dash' => ['billing.invoice', 'F-A', 5];
        yield 'no padding' => ['billing.invoice', 'FAC', 0];
    }

    #[DataProvider('invalidDefinitions')]
    public function test_invalid_definitions_are_rejected(string $key, string $prefix, int $padding): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SequenceDefinition($key, $prefix, padding: $padding);
    }
}
