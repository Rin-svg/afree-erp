<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Kpi;

/** Un indicateur prêt à afficher, avec son état. */
final readonly class KpiResult
{
    public const string STATUS_OK = 'ok';

    public const string STATUS_UNAVAILABLE = 'unavailable';

    public const string UNAVAILABLE_MESSAGE = 'Données indisponibles';

    public function __construct(
        public string $code,
        public string $label,
        public string $module,
        public ?string $value,
        public ?string $unit,
        public string $status = self::STATUS_OK,
    ) {}

    public static function unavailable(string $code, string $label, string $module, ?string $unit): self
    {
        return new self($code, $label, $module, null, $unit, self::STATUS_UNAVAILABLE);
    }

    /** @return array<string, string|null> */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'label' => $this->label,
            'module' => $this->module,
            'value' => $this->value,
            'unit' => $this->unit,
            'status' => $this->status,
            'message' => $this->status === self::STATUS_UNAVAILABLE ? self::UNAVAILABLE_MESSAGE : null,
        ];
    }
}
