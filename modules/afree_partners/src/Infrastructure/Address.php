<?php

declare(strict_types=1);

namespace Afree\Partners\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Billing or delivery address of a partner. Internal to afree_partners.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $partner_id
 * @property string $type
 * @property string $line1
 * @property string|null $line2
 * @property string $city
 * @property string|null $postal_code
 * @property string $country
 * @property bool $is_default
 * @property Carbon $created_at
 */
final class Address extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreepartners_address';

    protected $fillable = ['partner_id', 'type', 'line1', 'line2', 'city', 'postal_code', 'country', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'partner_id' => $this->partner_id,
            'type' => $this->type,
            'line1' => $this->line1,
            'line2' => $this->line2,
            'city' => $this->city,
            'postal_code' => $this->postal_code,
            'country' => $this->country,
            'is_default' => $this->is_default,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
