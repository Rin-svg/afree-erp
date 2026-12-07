<?php

declare(strict_types=1);

namespace Afree\Partners\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Person to reach inside a partner company. Internal to afree_partners.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $partner_id
 * @property string $first_name
 * @property string $last_name
 * @property string|null $job_title
 * @property string|null $email
 * @property string|null $phone
 * @property bool $is_primary
 * @property Carbon $created_at
 */
final class Contact extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreepartners_contact';

    protected $fillable = ['partner_id', 'first_name', 'last_name', 'job_title', 'email', 'phone', 'is_primary'];

    protected $casts = ['is_primary' => 'boolean'];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'partner_id' => $this->partner_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'job_title' => $this->job_title,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_primary' => $this->is_primary,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
