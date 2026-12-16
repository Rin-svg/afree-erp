<?php

declare(strict_types=1);

namespace Afree\Org\Infrastructure;

use Afree\Org\Contracts\OrgStructureQuery;

final class EloquentOrgStructureQuery implements OrgStructureQuery
{
    public function siteExists(string $siteId): bool
    {
        return Site::query()->whereKey($siteId)->where('is_active', true)->exists();
    }

    public function departmentExists(string $departmentId): bool
    {
        return Department::query()->whereKey($departmentId)->where('is_active', true)->exists();
    }

    public function listActiveSites(): array
    {
        return Site::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'is_headquarters', 'is_active'])
            ->map(static fn (Site $site): array => [
                'id' => $site->id,
                'code' => $site->code,
                'name' => $site->name,
                'is_headquarters' => $site->is_headquarters,
                'is_active' => $site->is_active,
            ])
            ->all();
    }

    public function listActiveDepartments(): array
    {
        return Department::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'site_id', 'parent_id', 'code', 'name', 'is_active'])
            ->map(static fn (Department $dept): array => [
                'id' => $dept->id,
                'site_id' => $dept->site_id,
                'parent_id' => $dept->parent_id,
                'code' => $dept->code,
                'name' => $dept->name,
                'is_active' => $dept->is_active,
            ])
            ->all();
    }
}
