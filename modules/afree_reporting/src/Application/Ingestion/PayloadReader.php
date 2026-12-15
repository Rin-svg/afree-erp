<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Ingestion;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Reporting\Domain\InvalidEventPayload;
use Illuminate\Support\Carbon;

/**
 * Lit les champs d'un événement reçu et refuse un format inattendu.
 */
final readonly class PayloadReader
{
    /** @param array<string, mixed> $payload */
    private function __construct(
        private string $eventName,
        private array $payload,
    ) {}

    public static function of(EventEnvelope $event): self
    {
        return new self($event->name, $event->payload);
    }

    /** @param array<string, mixed> $payload */
    public static function ofArray(string $eventName, array $payload): self
    {
        return new self($eventName, $payload);
    }

    public function string(string $field): string
    {
        $value = $this->payload[$field] ?? null;
        if (! is_string($value) || trim($value) === '') {
            throw InvalidEventPayload::missing($this->eventName, $field);
        }

        return trim($value);
    }

    public function optionalString(string $field): ?string
    {
        $value = $this->payload[$field] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /** Montant ou quantité, renvoyé en chaîne avec $scale décimales (« 1500.00 »). */
    public function decimal(string $field, int $scale = 2): string
    {
        $value = $this->payload[$field] ?? null;
        if (! is_numeric($value)) {
            throw InvalidEventPayload::missing($this->eventName, $field);
        }

        return number_format((float) $value, $scale, '.', '');
    }

    public function optionalDecimal(string $field, int $scale = 2): ?string
    {
        return is_numeric($this->payload[$field] ?? null) ? $this->decimal($field, $scale) : null;
    }

    /** Date au format Y-m-d. */
    public function date(string $field): string
    {
        $value = $this->string($field);
        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            throw InvalidEventPayload::missing($this->eventName, $field);
        }
    }

    public function currency(string $field = 'currency'): string
    {
        $value = strtoupper($this->string($field));
        if (preg_match('/^[A-Z]{3}$/', $value) !== 1) {
            throw InvalidEventPayload::missing($this->eventName, $field);
        }

        return $value;
    }

    /** @return list<array<string, mixed>> */
    public function list(string $field): array
    {
        $value = $this->payload[$field] ?? null;
        if (! is_array($value) || $value === [] || ! array_is_list($value)) {
            throw InvalidEventPayload::missing($this->eventName, $field);
        }

        foreach ($value as $item) {
            if (! is_array($item)) {
                throw InvalidEventPayload::missing($this->eventName, $field);
            }
        }

        /** @var list<array<string, mixed>> $value */
        return $value;
    }
}
