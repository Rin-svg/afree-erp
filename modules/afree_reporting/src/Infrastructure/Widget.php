<?php

declare(strict_types=1);

namespace Afree\Reporting\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $dashboard_id
 * @property string $type
 * @property string $reference
 * @property string|null $title
 * @property int $position
 * @property int $width
 */
final class Widget extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'reporting_widgets';

    protected $fillable = ['dashboard_id', 'type', 'reference', 'title', 'position', 'width'];

    protected $casts = ['position' => 'integer', 'width' => 'integer'];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'dashboard_id' => $this->dashboard_id,
            'type' => $this->type,
            'reference' => $this->reference,
            'title' => $this->title,
            'position' => $this->position,
            'width' => $this->width,
        ];
    }
}
