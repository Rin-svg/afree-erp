<?php

declare(strict_types=1);

namespace Afree\Org\Contracts;

/**
 * Public read-only contract for downstream modules (e.g. afree_hr, afree_reporting).
 */
interface OrgStructureQuery
{
    public function siteExists(string $siteId): bool;

    public function departmentExists(string $departmentId): bool;

    /**
     * @return list<array{id: string, code: string, name: string, is_headquarters: bool, is_active: bool}>
     */
    public function listActiveSites(): array;

    /**
     * @return list<array{id: string, site_id: string|null, parent_id: string|null, code: string, name: string, is_active: bool}>
     */
    public function listActiveDepartments(): array;
}
