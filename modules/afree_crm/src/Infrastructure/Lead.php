<?php

declare(strict_types=1);

namespace Afree\Crm\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Crm\Domain\LeadStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Prospect not yet a customer. Internal to afree_crm.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string|null $company_name
 * @property string|null $email
 * @property string|null $phone
 * @property string $source
 * @property string $status
 * @property string|null $notes
 * @property string|null $partner_id
 * @property Carbon|null $converted_at
 * @property string|null $disqualified_reason
 * @property string|null $owner_user_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class Lead extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreecrm_lead';

    protected $fillable = [
        'name', 'company_name', 'email', 'phone', 'source', 'status', 'notes',
        'partner_id', 'converted_at', 'disqualified_reason', 'owner_user_id',
    ];

    protected $casts = [
        'converted_at' => 'datetime',
    ];

    public function isOpen(): bool
    {
        return LeadStatus::from($this->status)->isOpen();
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'company_name' => $this->company_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'source' => $this->source,
            'status' => $this->status,
            'notes' => $this->notes,
            'partner_id' => $this->partner_id,
            'converted_at' => $this->converted_at?->toIso8601String(),
            'disqualified_reason' => $this->disqualified_reason,
            'owner_user_id' => $this->owner_user_id,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
