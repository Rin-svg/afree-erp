<?php

declare(strict_types=1);

namespace Afree\Reporting\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $name
 * @property string|null $description
 * @property string|null $role_code
 * @property bool $is_default
 * @property string|null $created_by
 * @property Carbon $created_at
 */
final class Dashboard extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'reporting_dashboards';

    protected $fillable = ['name', 'description', 'role_code', 'is_default', 'created_by'];

    protected $casts = ['is_default' => 'boolean'];

    /** @return HasMany<Widget, $this> */
    public function widgets(): HasMany
    {
        return $this->hasMany(Widget::class, 'dashboard_id')->orderBy('position');
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'role_code' => $this->role_code,
            'is_default' => $this->is_default,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
