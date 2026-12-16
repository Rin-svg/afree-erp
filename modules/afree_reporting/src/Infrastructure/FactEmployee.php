<?php

declare(strict_types=1);

namespace Afree\Reporting\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Un employé, pour l'indicateur des effectifs.
 * Interne à afree_reporting. Table en insertion seule, remplie par les listeners.
 */
final class FactEmployee extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    public $timestamps = false;

    protected $table = 'reporting_fact_employees';

    protected $fillable = ['message_id', 'employee_id', 'department', 'hired_on', 'recorded_at'];

    protected $casts = ['recorded_at' => 'datetime'];
}
