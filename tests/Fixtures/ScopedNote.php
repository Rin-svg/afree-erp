<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $body
 */
final class ScopedNote extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'test_scoped_notes';

    protected $fillable = ['organization_id', 'body'];
}
