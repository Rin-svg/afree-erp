<?php

declare(strict_types=1);

namespace Afree\Org\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $code
 * @property string $name
 * @property string|null $address
 * @property string|null $city
 * @property string|null $country_code
 * @property bool $is_headquarters
 * @property bool $is_active
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class Site extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'org_sites';

    protected $fillable = [
        'code',
        'name',
        'address',
        'city',
        'country_code',
        'is_headquarters',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_headquarters' => 'bool',
            'is_active' => 'bool',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'address' => $this->address,
            'city' => $this->city,
            'country_code' => $this->country_code,
            'is_headquarters' => $this->is_headquarters,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
