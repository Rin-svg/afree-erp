<?php

declare(strict_types=1);

namespace Afree\Ui\Test\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A short note shared with the current organization.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $user_id
 * @property string $content
 * @property Carbon $created_at
 */
final class TeamNote extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreeuitest_notes';

    protected $fillable = ['user_id', 'content'];
}
