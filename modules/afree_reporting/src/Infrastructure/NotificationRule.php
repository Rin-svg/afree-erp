<?php

declare(strict_types=1);

namespace Afree\Reporting\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $name
 * @property string $type
 * @property string|null $threshold
 * @property string $recipient_user_id
 * @property bool $is_active
 * @property Carbon|null $last_triggered_at
 * @property int $trigger_count
 * @property Carbon $created_at
 */
final class NotificationRule extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'reporting_notification_rules';

    protected $fillable = ['name', 'type', 'threshold', 'recipient_user_id', 'is_active'];

    protected $casts = [
        'threshold' => 'decimal:3',
        'is_active' => 'boolean',
        'last_triggered_at' => 'datetime',
        'trigger_count' => 'integer',
    ];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'threshold' => $this->threshold,
            'recipient_user_id' => $this->recipient_user_id,
            'is_active' => $this->is_active,
            'last_triggered_at' => $this->last_triggered_at?->toIso8601String(),
            'trigger_count' => $this->trigger_count,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
