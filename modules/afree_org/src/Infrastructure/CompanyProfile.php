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
 * @property string $legal_name
 * @property string|null $trade_name
 * @property string|null $tax_id
 * @property string|null $registration_number
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $website
 * @property string|null $address
 * @property string|null $city
 * @property string|null $country_code
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class CompanyProfile extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'org_company_profiles';

    protected $fillable = [
        'legal_name',
        'trade_name',
        'tax_id',
        'registration_number',
        'email',
        'phone',
        'website',
        'address',
        'city',
        'country_code',
    ];

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'legal_name' => $this->legal_name,
            'trade_name' => $this->trade_name,
            'tax_id' => $this->tax_id,
            'registration_number' => $this->registration_number,
            'email' => $this->email,
            'phone' => $this->phone,
            'website' => $this->website,
            'address' => $this->address,
            'city' => $this->city,
            'country_code' => $this->country_code,
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
