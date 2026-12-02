<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Organizations;

use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Restricts every Eloquent query to the current organization. Without an
 * organization the query is refused instead of returning every row.
 */
final class OrganizationScope implements Scope
{
    public const string COLUMN = 'organization_id';

    /**
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where(
            $model->qualifyColumn(self::COLUMN),
            Container::getInstance()->make(OrganizationContext::class)->require(),
        );
    }
}
