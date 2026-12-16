<?php

declare(strict_types=1);

namespace Afree\Hr\Contracts\Dto;

final readonly class EmployeeSummary
{
    public function __construct(
        public string $id,
        public string $reference,
        public string $fullName,
        public string $email,
        public ?string $departmentId,
        public ?string $managerId,
        public ?string $userId,
        public string $status,
    ) {}
}
