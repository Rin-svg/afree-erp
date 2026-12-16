<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $employee_id
 * @property string $work_date
 * @property string $status
 * @property string|null $check_in
 * @property string|null $check_out
 * @property string|null $note
 */
final class Attendance extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'hr_attendances';

    protected $fillable = ['employee_id', 'work_date', 'status', 'check_in', 'check_out', 'note'];

    /** Minutes travaillées, 0 sans heure d'arrivée ou de départ. */
    public function workedMinutes(): int
    {
        if ($this->check_in === null || $this->check_out === null) {
            return 0;
        }

        return self::minutes($this->check_out) - self::minutes($this->check_in);
    }

    public static function minutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'work_date' => Employee::day($this->work_date),
            'status' => $this->status,
            'check_in' => $this->check_in,
            'check_out' => $this->check_out,
            'note' => $this->note,
            'worked_minutes' => $this->workedMinutes(),
        ];
    }
}
