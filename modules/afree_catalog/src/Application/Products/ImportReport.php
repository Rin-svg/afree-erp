<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Products;

final readonly class ImportReport
{
    /** @param list<array{line: int, message: string}> $errors */
    public function __construct(
        public int $importedCount,
        public int $rejectedCount,
        public array $errors,
    ) {}

    /** @return array{imported: int, rejected: int, errors: list<array{line: int, message: string}>} */
    public function toApiArray(): array
    {
        return [
            'imported' => $this->importedCount,
            'rejected' => $this->rejectedCount,
            'errors' => $this->errors,
        ];
    }
}
