<?php

declare(strict_types=1);

namespace Tests\Unit\Reporting;

use Afree\Reporting\Application\Ingestion\PayloadReader;
use Afree\Reporting\Domain\InvalidEventPayload;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Lecture des champs d'un événement (valeurs fictives). */
final class PayloadReaderTest extends TestCase
{
    public function test_values_are_normalized(): void
    {
        $reader = PayloadReader::ofArray('sales.order_validated', [
            'name' => '  Client fictif  ',
            'amount' => 1500,
            'quantity' => '-2.5',
            'date' => '2026-11-05T10:30:00+01:00',
            'currency' => 'xaf',
            'empty' => '',
        ]);

        $this->assertSame('Client fictif', $reader->string('name'));
        $this->assertSame('1500.00', $reader->decimal('amount'));
        $this->assertSame('-2.500', $reader->decimal('quantity', 3));
        $this->assertSame('2026-11-05', $reader->date('date'));
        $this->assertSame('XAF', $reader->currency());
        $this->assertNull($reader->optionalString('empty'));
        $this->assertNull($reader->optionalDecimal('missing'));
    }

    /** @return iterable<string, array{0: string, 1: array<string, mixed>}> */
    public static function invalidPayloads(): iterable
    {
        yield 'texte manquant' => ['string', []];
        yield 'montant non numérique' => ['decimal', ['field' => 'beaucoup']];
        yield 'date invalide' => ['date', ['field' => 'pas une date']];
        yield 'devise invalide' => ['currency', ['currency' => 'FCFA']];
        yield 'liste vide' => ['list', ['field' => []]];
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('invalidPayloads')]
    public function test_an_unexpected_format_is_refused(string $method, array $payload): void
    {
        $reader = PayloadReader::ofArray('sales.order_validated', $payload);

        $this->expectException(InvalidEventPayload::class);

        $value = match ($method) {
            'string' => $reader->string('field'),
            'decimal' => $reader->decimal('field'),
            'date' => $reader->date('field'),
            'currency' => $reader->currency(),
            default => $reader->list('field'),
        };

        $this->fail('Format accepté à tort : '.var_export($value, true));
    }
}
