<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

/** Result of a partner import: what was accepted and what was refused, why. */
final readonly class ImportReport
{
    /**
     * @param  list<array{line: int, message: string}>  $errors
     */
    public function __construct(
        public int $imported,
        public int $rejected,
        public array $errors,
    ) {}

    /** @return array{imported: int, rejected: int, errors: list<array{line: int, message: string}>} */
    public function toApiArray(): array
    {
        return [
            'imported' => $this->imported,
            'rejected' => $this->rejected,
            'errors' => $this->errors,
        ];
    }
}
