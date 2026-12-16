<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $code
 * @property string $name
 * @property bool $is_paid
 * @property string|null $annual_allowance
 * @property bool $is_active
 */
final class LeaveType extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'hr_leave_types';

    protected $fillable = ['code', 'name', 'is_paid', 'annual_allowance', 'is_active'];

    protected $casts = [
        'is_paid' => 'boolean',
        'is_active' => 'boolean',
        'annual_allowance' => 'decimal:1',
    ];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'is_paid' => $this->is_paid,
            'annual_allowance' => $this->annual_allowance,
            'is_active' => $this->is_active,
        ];
    }
}
