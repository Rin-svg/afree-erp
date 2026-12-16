<?php

declare(strict_types=1);

namespace Afree\Reporting\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Trace d'un rapport lancé ou exporté.
 *
 * @property string $id
 * @property string $report_code
 * @property string $status
 * @property string|null $format
 * @property array<string, mixed> $filters
 * @property int $row_count
 * @property string|null $requested_by
 * @property Carbon $ran_at
 */
final class ReportRun extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    public const string STATUS_COMPLETED = 'completed';

    public const string STATUS_UNAVAILABLE = 'unavailable';

    public $timestamps = false;

    protected $table = 'reporting_report_runs';

    protected $fillable = ['report_code', 'status', 'format', 'filters', 'row_count', 'requested_by', 'ran_at'];

    protected $casts = ['filters' => 'array', 'row_count' => 'integer', 'ran_at' => 'datetime'];
}
