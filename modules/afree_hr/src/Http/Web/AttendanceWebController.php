<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Hr\Application\Attendance\AttendanceRegister;
use Afree\Hr\Application\Attendance\SearchAttendances;
use Afree\Hr\Domain\AttendanceStatus;
use Afree\Hr\Http\Web\Concerns\HandlesHrWeb;
use Afree\Hr\Infrastructure\Attendance;
use Afree\Hr\Infrastructure\Employee;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Écrans web des présences : liste, filtre et saisie journalière. */
final class AttendanceWebController
{
    use HandlesHrWeb;

    public function index(
        Request $request,
        SearchAttendances $listAttendances,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'employee_id' => ['sometimes', 'nullable', 'uuid'],
            'from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ]);

        $employeeId = is_string($input['employee_id'] ?? null) ? $input['employee_id'] : null;
        $from = is_string($input['from'] ?? null) ? $input['from'] : null;
        $to = is_string($input['to'] ?? null) ? $input['to'] : null;
        $employees = Employee::query()->orderBy('last_name')->orderBy('first_name')->get();
        $employeeNames = [];
        foreach ($employees as $employee) {
            $employeeNames[$employee->id] = $employee->fullName();
        }

        return view('hr::attendances.index', [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'attendances' => $listAttendances([
                'employee_id' => $employeeId,
                'from' => $from,
                'to' => $to,
                'per_page' => 50,
            ])->withQueryString(),
            'filters' => ['employee_id' => $employeeId, 'from' => $from, 'to' => $to],
            'employees' => $employees,
            'employeeNames' => $employeeNames,
        ]);
    }

    public function store(Request $request, AttendanceRegister $register): RedirectResponse
    {
        /** @var array{employee_id: string, work_date: string, status: string, check_in?: string|null, check_out?: string|null, note?: string|null} $input */
        $input = $request->validate([
            'employee_id' => ['required', 'uuid'],
            'work_date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', 'string', Rule::in(AttendanceStatus::values())],
            'check_in' => ['sometimes', 'nullable', 'date_format:H:i'],
            'check_out' => ['sometimes', 'nullable', 'date_format:H:i'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $this->mapErrors(static fn (): Attendance => $register($input));

        return redirect()
            ->route('hr.attendances.index')
            ->with('status', __('hr::ui.messages.attendance_recorded'));
    }
}
