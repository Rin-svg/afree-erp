<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Ingestion;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Reporting\Domain\InvalidEventPayload;
use Afree\Reporting\Infrastructure\FactStockMovement;
use Illuminate\Support\Carbon;

final class StockFacts
{
    /** Types de mouvement acceptés (fiche du module 4). */
    public const array MOVEMENT_TYPES = ['in', 'out', 'transfer', 'adjustment'];

    public function recordMovement(EventEnvelope $event): void
    {
        $movement = PayloadReader::of($event);
        $type = $movement->string('movement_type');
        if (! in_array($type, self::MOVEMENT_TYPES, true)) {
            throw InvalidEventPayload::missing($event->name, 'movement_type');
        }

        $unitCost = $movement->optionalDecimal('unit_cost');

        FactStockMovement::query()->create([
            'message_id' => $event->messageId,
            'movement_id' => $movement->string('movement_id'),
            'product_id' => $movement->string('product_id'),
            'product_name' => $movement->string('product_name'),
            'warehouse_id' => $movement->optionalString('warehouse_id'),
            'movement_type' => $type,
            'quantity' => $movement->decimal('quantity', 3),
            'unit_cost' => $unitCost,
            'currency' => $unitCost === null ? null : $movement->currency(),
            'occurred_on' => $movement->date('occurred_at'),
            'recorded_at' => Carbon::now(),
        ]);
    }
}
