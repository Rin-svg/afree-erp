<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Hr\Application\Leaves\CancelLeaveRequest;
use Afree\Hr\Application\Leaves\DecideLeaveRequest;
use Afree\Hr\Application\Leaves\SearchLeaveRequests;
use Afree\Hr\Application\Leaves\SubmitLeaveRequest;
use Afree\Hr\Domain\EmployeeStatus;
use Afree\Hr\Domain\LeaveStatus;
use Afree\Hr\Http\Web\Concerns\HandlesHrWeb;
use Afree\Hr\Infrastructure\Employee;
use Afree\Hr\Infrastructure\LeaveRequest;
use Afree\Hr\Infrastructure\LeaveType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Écrans web des demandes de congé : liste, création, validation, refus et annulation. */
final class LeaveRequestWebController
{
    use HandlesHrWeb;

    public function index(
        Request $request,
        SearchLeaveRequests $listLeaveRequests,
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

        $requests = $listLeaveRequests([
            'employee_id' => $employeeId,
            'status' => $status,
            'per_page' => 25,
        ])->withQueryString();

        $ids = $requests->getCollection()->pluck('employee_id')->unique()->values()->all();
        $names = Employee::query()->whereIn('id', $ids)->get()
            ->mapWithKeys(static fn (Employee $employee): array => [$employee->id => $employee->fullName()])
            ->all();

        return view('hr::leave-requests.index', [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'requests' => $requests,
            'employeeNames' => $names,
            'employees' => Employee::query()->orderBy('last_name')->orderBy('first_name')->get(),
            'filters' => ['employee_id' => $employeeId, 'status' => $status],
        ]);
    }

    public function create(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        $selected = $request->query('employee_id');

        return view('hr::leave-requests.create', [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'employees' => Employee::query()
                ->where('status', EmployeeStatus::Active->value)
                ->orderBy('last_name')->orderBy('first_name')->get(),
            'leaveTypes' => LeaveType::query()->where('is_active', true)->orderBy('code')->get(),
            'selectedEmployee' => is_string($selected) ? $selected : null,
        ]);
    }

    public function store(Request $request, SubmitLeaveRequest $submitLeaveRequest): RedirectResponse
    {
        /** @var array{employee_id: string, leave_type_id: string, start_date: string, end_date: string, reason?: string|null} $input */
        $input = $request->validate([
            'employee_id' => ['required', 'uuid'],
            'leave_type_id' => ['required', 'uuid'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        $userId = $this->userId($request);
        $this->mapErrors(static fn (): LeaveRequest => $submitLeaveRequest($input, $userId));

        return redirect()
            ->route('hr.leave-requests.index')
            ->with('status', __('hr::ui.messages.leave_requested'));
    }

    public function approve(Request $request, string $leaveRequest, DecideLeaveRequest $decideLeave): RedirectResponse
    {
        $comment = $this->comment($request);
        $userId = $this->userId($request);
        $this->mapErrors(static fn (): LeaveRequest => $decideLeave->approve($leaveRequest, $userId, $comment));

        return redirect()
            ->route('hr.leave-requests.index')
            ->with('status', __('hr::ui.messages.leave_approved'));
    }

    public function reject(Request $request, string $leaveRequest, DecideLeaveRequest $decideLeave): RedirectResponse
    {
        $comment = $this->comment($request);
        $userId = $this->userId($request);
        $this->mapErrors(static fn (): LeaveRequest => $decideLeave->reject($leaveRequest, $userId, $comment));

        return redirect()
            ->route('hr.leave-requests.index')
            ->with('status', __('hr::ui.messages.leave_rejected'));
    }

    public function cancel(string $leaveRequest, CancelLeaveRequest $cancelLeave): RedirectResponse
    {
        $this->mapErrors(static fn (): LeaveRequest => $cancelLeave($leaveRequest));

        return redirect()
            ->route('hr.leave-requests.index')
            ->with('status', __('hr::ui.messages.leave_cancelled'));
    }

    private function comment(Request $request): ?string
    {
        /** @var array{comment?: string|null} $input */
        $input = $request->validate(['comment' => ['sometimes', 'nullable', 'string', 'max:500']]);

        return $input['comment'] ?? null;
    }

    private function userId(Request $request): ?string
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id === null ? null : (string) $id;
    }
}
