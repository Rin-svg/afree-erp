<?php

declare(strict_types=1);

namespace Afree\Demo\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $number
 * @property string $status
 * @property Carbon $created_at
 */
final class Probe extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'demo_probe';

    protected $fillable = ['number', 'status'];

    /**
     * @return array{id: string, number: string|null, status: string, created_at: string}
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
