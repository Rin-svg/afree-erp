<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Hr\Application\Leaves\CancelLeave;
use Afree\Hr\Application\Leaves\DecideLeave;
use Afree\Hr\Application\Leaves\ListLeaveRequests;
use Afree\Hr\Application\Leaves\RequestLeave;
use Afree\Hr\Domain\EmployeeNotFound;
use Afree\Hr\Domain\EmployeeStatus;
use Afree\Hr\Domain\EmployeeTerminated;
use Afree\Hr\Domain\LeaveConflict;
use Afree\Hr\Domain\LeaveRequestInvalid;
use Afree\Hr\Domain\LeaveRequestNotFound;
use Afree\Hr\Domain\LeaveStatus;
use Afree\Hr\Domain\LeaveTypeInvalid;
use Afree\Hr\Domain\LeaveTypeNotFound;
use Afree\Hr\Http\Web\Concerns\HandlesHrWeb;
use Afree\Hr\Infrastructure\Employee;
use Afree\Hr\Infrastructure\LeaveType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Écrans web des demandes de congé : liste, création, validation, refus et annulation. */
final class LeaveWebController
{
    use HandlesHrWeb;

    public function index(
        Request $request,
        ListLeaveRequests $listLeaveRequests,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'employee_id' => ['sometimes', 'nullable', 'uuid'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(LeaveStatus::values())],
        ]);

        $employeeId = is_string($input['employee_id'] ?? null) ? $input['employee_id'] : null;
        $status = is_string($input['status'] ?? null) ? $input['status'] : null;
        $employees = Employee::query()->orderBy('last_name')->orderBy('first_name')->get();
        $employeeNames = [];
        foreach ($employees as $employee) {
            $employeeNames[$employee->id] = $employee->fullName();
        }

        /** @var view-string $view */
        $view = 'hr::leaves.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'leaves' => $listLeaveRequests(['employee_id' => $employeeId, 'status' => $status, 'per_page' => 25])->withQueryString(),
            'filters' => ['employee_id' => $employeeId, 'status' => $status],
            'employees' => $employees,
            'employeeNames' => $employeeNames,
        ]);
    }

    public function create(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        /** @var view-string $view */
        $view = 'hr::leaves.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'employees' => Employee::query()
                ->where('status', EmployeeStatus::Active->value)
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(),
            'leaveTypes' => LeaveType::query()->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request, RequestLeave $requestLeave): RedirectResponse
    {
        /** @var array{employee_id: string, leave_type_id: string, start_date: string, end_date: string, reason?: string|null} $input */
        $input = $request->validate([
            'employee_id' => ['required', 'uuid'],
            'leave_type_id' => ['required', 'uuid'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);

        try {
            $requestLeave($input, $this->userId($request));
        } catch (EmployeeNotFound|EmployeeTerminated|LeaveTypeNotFound|LeaveTypeInvalid|LeaveRequestInvalid|LeaveConflict $e) {
            return $this->failure($e);
        }

        return redirect()
            ->route('hr.leaves.index')
            ->with('status', __('hr::ui.messages.leave_requested'));
    }

    public function approve(Request $request, string $leaveRequest, DecideLeave $decideLeave): RedirectResponse
    {
        try {
            $decideLeave->approve($leaveRequest, $this->userId($request), $this->comment($request));
        } catch (LeaveRequestNotFound $e) {
            $this->notFound($e);
        } catch (LeaveConflict|EmployeeNotFound $e) {
            return $this->failure($e);
        }

        return redirect()
            ->route('hr.leaves.index')
            ->with('status', __('hr::ui.messages.leave_approved'));
    }

    public function reject(Request $request, string $leaveRequest, DecideLeave $decideLeave): RedirectResponse
    {
        try {
            $decideLeave->reject($leaveRequest, $this->userId($request), $this->comment($request));
        } catch (LeaveRequestNotFound $e) {
            $this->notFound($e);
        } catch (LeaveConflict|EmployeeNotFound $e) {
            return $this->failure($e);
        }

        return redirect()
            ->route('hr.leaves.index')
            ->with('status', __('hr::ui.messages.leave_rejected'));
    }

    public function cancel(string $leaveRequest, CancelLeave $cancelLeave): RedirectResponse
    {
        try {
            $cancelLeave($leaveRequest);
        } catch (LeaveRequestNotFound $e) {
            $this->notFound($e);
        } catch (LeaveConflict $e) {
            return $this->failure($e);
        }

        return redirect()
            ->route('hr.leaves.index')
            ->with('status', __('hr::ui.messages.leave_cancelled'));
    }

    private function comment(Request $request): ?string
    {
        /** @var array{comment?: string|null} $input */
        $input = $request->validate(['comment' => ['sometimes', 'nullable', 'string', 'max:500']]);

        return $input['comment'] ?? null;
    }
}
