<?php

declare(strict_types=1);

namespace Afree\Base\Identity;

use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * Sanctum token stored in the core's own table. Its abilities are
 * permission codes: a token can narrow what its user may do, never widen it.
 *
 * @property list<string> $abilities
 * @property string $name
 * @property Carbon|null $expires_at
 */
final class PersonalAccessToken extends SanctumPersonalAccessToken
{
    protected $table = 'base_personal_access_tokens';
}
