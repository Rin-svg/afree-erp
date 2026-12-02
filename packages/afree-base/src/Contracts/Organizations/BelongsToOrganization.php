<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Organizations;

use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;

/**
 * Isolates an Eloquent model by organization:
 *
 * - every query is filtered on the current organization (fail closed);
 * - organization_id is filled from the context on creation, and a different
 *   explicit value is refused;
 * - an existing record can never be moved to another organization.
 *
 * Code that legitimately crosses organizations (maintenance commands) must
 * say so explicitly with withoutGlobalScope(OrganizationScope::class).
 * Query-builder calls (DB::table) bypass Eloquent and must filter themselves.
 *
 * @mixin Model
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope(new OrganizationScope);

        static::creating(static function (Model $model): void {
            $current = Container::getInstance()->make(OrganizationContext::class)->require();
            $declared = $model->getAttribute(OrganizationScope::COLUMN);

            if ($declared === null) {
                $model->setAttribute(OrganizationScope::COLUMN, $current);

                return;
            }

            if (strtolower((string) $declared) !== $current) {
                throw CrossOrganizationWrite::forModel($model::class);
            }
        });

        static::updating(static function (Model $model): void {
            if ($model->isDirty(OrganizationScope::COLUMN)) {
                throw CrossOrganizationWrite::reassignment($model::class);
            }
        });
    }
}
