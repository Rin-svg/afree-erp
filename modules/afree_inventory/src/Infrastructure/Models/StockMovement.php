<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure\Models;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Interne au module. Table en ajout seul : jamais de update/delete. */
final class StockMovement extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'inventory_movements';

    protected $guarded = [];
}
