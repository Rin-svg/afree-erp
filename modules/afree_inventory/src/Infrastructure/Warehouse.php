<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Place where stock is kept. Internal to afree_inventory: other modules only
 * see warehouse ids.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $code
 * @property string $name
 * @property string|null $address
 * @property bool $is_default
 * @property Carbon $created_at
 * @property Carbon|null $deleted_at
 */
final class Warehouse extends Model
{
    use BelongsToOrganization;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'inventory_warehouses';

    protected $fillable = ['code', 'name', 'address', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'address' => $this->address,
            'is_default' => $this->is_default,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
