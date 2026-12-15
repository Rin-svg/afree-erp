<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Catalog\Contracts\Dto\UnitSummary;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Unit of measure (sac, kg, heure...). Internal to afree_catalog.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $code
 * @property string $name
 * @property string|null $symbol
 * @property int $decimals
 */
final class Unit extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'catalog_units';

    protected $fillable = ['code', 'name', 'symbol', 'decimals'];

    protected $casts = [
        'decimals' => 'integer',
    ];

    public function toSummary(): UnitSummary
    {
        return new UnitSummary($this->id, $this->code, $this->name, $this->symbol, $this->decimals);
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'symbol' => $this->symbol,
            'decimals' => $this->decimals,
        ];
    }
}
