<?php

declare(strict_types=1);

namespace Afree\Base\Identity;

use Afree\Base\Contracts\Organizations\HasOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * An account that signs in to Afree-ERP. Each user belongs to exactly one
 * organization; other modules only keep the user's UUID.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string $email
 * @property string|null $locale
 * @property string|null $profile_photo_path
 * @property bool $is_active
 * @property string|null $remember_token
 * @property int $auth_version
 * @property string|null $mfa_secret
 * @property Carbon|null $mfa_enabled_at
 * @property int|null $mfa_last_counter
 */
final class User extends Authenticatable implements HasOrganization
{
    use HasApiTokens;
    use HasUuids;
    use Notifiable;

    protected $table = 'base_users';

    /**
     * Mirrors the column default so a freshly created user is active before
     * being reloaded from the database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'organization_id',
        'name',
        'email',
        'password',
        'is_active',
        'locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
    ];

    public function organizationId(): string
    {
        return $this->organization_id;
    }

    /**
     * Emails are compared case-insensitively by storing them in lower case.
     */
    public function setEmailAttribute(string $email): void
    {
        $this->attributes['email'] = mb_strtolower(trim($email));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'auth_version' => 'integer',
            'last_login_at' => 'immutable_datetime',
            'mfa_enabled_at' => 'immutable_datetime',
        ];
    }
}
