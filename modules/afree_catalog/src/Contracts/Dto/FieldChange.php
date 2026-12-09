<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Dto;

/**
 * Un champ modifié : ancienne et nouvelle valeur, toujours en texte.
 *
 * @since 0.1
 */
final readonly class FieldChange
{
    public function __construct(
        public string $fieldName,
        public ?string $oldValue,
        public ?string $newValue,
    ) {}
}
