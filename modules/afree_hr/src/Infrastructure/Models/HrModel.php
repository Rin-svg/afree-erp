<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure\Models;

use Afree\Base\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Modèle de base du module : UUID + portée « organisation » fournie par afree_base. Interne au module. */
abstract class HrModel extends Model
{
    use HasUuids;
    use BelongsToOrganization;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];
}
