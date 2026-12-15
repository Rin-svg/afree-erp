<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure\Models;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Interne au module : ne jamais importer depuis un autre module. */
final class StockLevel extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'inventory_stock_levels';

    protected $guarded = [];
}
