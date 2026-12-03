<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Testing;

use Afree\Base\Contracts\Audit\AuditTrail;

final class AuditTrailFake implements AuditTrail
{
    /**
     * @var list<array{
     *     action: string,
     *     subject_type: string|null,
     *     subject_id: string|null,
     *     changes: array<string, mixed>,
     *     metadata: array<string, mixed>
     * }>
     */
    private array $records = [];

    public function record(
        string $action,
        ?string $subjectType = null,
        ?string $subjectId = null,
        array $changes = [],
        array $metadata = [],
    ): void {
        $this->records[] = [
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'changes' => $changes,
            'metadata' => $metadata,
        ];
    }

    /**
     * @return list<array{
     *     action: string,
     *     subject_type: string|null,
     *     subject_id: string|null,
     *     changes: array<string, mixed>,
     *     metadata: array<string, mixed>
     * }>
     */
    public function records(): array
    {
        return $this->records;
    }
}
