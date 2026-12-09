<?php

declare(strict_types=1);

namespace Afree\Partners\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Customer and/or supplier of the organization. Internal to afree_partners:
 * other modules use the public PartnerDirectory contract instead.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property bool $is_customer
 * @property bool $is_supplier
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $tax_number
 * @property string $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class Partner extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreepartners_partner';

    protected $fillable = ['name', 'is_customer', 'is_supplier', 'email', 'phone', 'tax_number', 'status'];

    protected $casts = [
        'is_customer' => 'boolean',
        'is_supplier' => 'boolean',
    ];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_customer' => $this->is_customer,
            'is_supplier' => $this->is_supplier,
            'email' => $this->email,
            'phone' => $this->phone,
            'tax_number' => $this->tax_number,
            'status' => $this->status,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
