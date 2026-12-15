<?php

declare(strict_types=1);

namespace Afree\Service\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

final readonly class MaterialRecorded implements IntegrationEvent
{
    public function __construct(
        public string $materialId,
        public string $interventionId,
        public string $label,
        public string $quantity,
        public ?string $unit,
    ) {}

    public static function eventName(): string
    {
        return 'service.material_recorded';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'material_id' => $this->materialId,
            'intervention_id' => $this->interventionId,
            'label' => $this->label,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
        ];
    }
}
