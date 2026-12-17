<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Hr\Application\Attendance\AttendanceSummary;
use Afree\Hr\Application\Employees\EmployeeDirectory;
use Afree\Hr\Application\Employees\EmployeeLookup;
use Afree\Hr\Application\Employees\ListEmployees;
use Afree\Hr\Application\Leaves\LeaveBalance;
use Afree\Hr\Domain\EmployeeNotFound;
use Afree\Hr\Domain\EmployeeStatus;
use Afree\Hr\Http\Web\Concerns\HandlesHrWeb;
use Afree\Hr\Infrastructure\LeaveRequest;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Écrans de consultation : liste des employés et fiche d'un employé. */
final class HrWebController
{
    use HandlesHrWeb;

    public function index(
        Request $request,
        ListEmployees $listEmployees,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:120'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(EmployeeStatus::values())],
        ]);
        $q = is_string($input['q'] ?? null) ? $input['q'] : null;
        $status = is_string($input['status'] ?? null) ? $input['status'] : null;

        return view('hr::index', [
            'navigation' => $navigation->for($this->user($request)),
            'abilities' => $this->abilities($request, $authorizer),
            'employees' => $listEmployees(['q' => $q, 'status' => $status, 'per_page' => 25])->withQueryString(),
            'filters' => ['q' => $q, 'status' => $status],
        ]);
    }

    public function show(
        Request $request,
        string $employee,
        EmployeeLookup $employees,
        LeaveBalance $balances,
        AttendanceSummary $summary,
        Navigation $navigation,
        Authorizer $authorizer,
        EmployeeDirectory $directory,
    ): View {
        $user = $this->user($request);

        try {
            $found = $employees->get($employee);
        } catch (EmployeeNotFound $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }

        $found->load('children');
        $canReadLeaves = $authorizer->allows($user, 'hr.leave.read');
        $canReadAttendance = $authorizer->allows($user, 'hr.attendance.read');
        $tabs = ['overview', 'health', 'family', 'account'];
        if ($canReadLeaves) {
            $tabs[] = 'leaves';
        }
        if ($canReadAttendance) {
            $tabs[] = 'attendance';
        }
        $requestedTab = $request->query('tab');
        $activeTab = is_string($requestedTab) && in_array($requestedTab, $tabs, true) ? $requestedTab : 'overview';

        return view('hr::show', [
            'navigation' => $navigation->for($user),
            'abilities' => $this->abilities($request, $authorizer),
            'employee' => $found,
            'children' => $found->children,
            'account' => $directory->account($found->user_id),
            'departmentName' => $directory->departmentName($found->department_id),
            'tabs' => $tabs,
            'activeTab' => $activeTab,
            'balances' => $canReadLeaves ? $balances->all($found, Carbon::today()->year) : null,
            'leaves' => $canReadLeaves
                ? LeaveRequest::query()->with('leaveType')->where('employee_id', $found->id)->orderByDesc('start_date')->limit(10)->get()
                : null,
            'summary' => $canReadAttendance ? $summary->of($found, Carbon::today()->format('Y-m')) : null,
        ]);
    }

    private function user(Request $request): Authenticatable
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        return $user;
    }
}
