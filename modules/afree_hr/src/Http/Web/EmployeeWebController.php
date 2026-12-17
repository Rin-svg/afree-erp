<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Hr\Application\Employees\CreateEmployee;
use Afree\Hr\Application\Employees\EmployeeDirectory;
use Afree\Hr\Application\Employees\EmployeeLookup;
use Afree\Hr\Application\Employees\ManageEmployeeChildren;
use Afree\Hr\Application\Employees\TerminateEmployee;
use Afree\Hr\Application\Employees\UpdateEmployee;
use Afree\Hr\Http\EmployeeRules;
use Afree\Hr\Http\Web\Concerns\HandlesHrWeb;
use Afree\Hr\Infrastructure\Employee;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Écrans web de gestion des employés : créer, modifier, enfants et sortie. */
final class EmployeeWebController
{
    use HandlesHrWeb;

    public function create(
        Request $request,
        Navigation $navigation,
        Authorizer $authorizer,
        EmployeeDirectory $directory,
    ): View {
        return view('hr::employees.create', [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'employee' => null,
            'departments' => $directory->departments(),
            'accounts' => $directory->accounts(),
        ]);
    }

    public function store(Request $request, CreateEmployee $createEmployee, EmployeeRules $rules): RedirectResponse
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validate($rules->forWrite(true));
        $input = SaveEmployeeInput::normalize($validated);
        $employee = $this->mapErrors(static fn (): Employee => $createEmployee($input));

        return redirect()
            ->route('hr.employees.show', ['employee' => $employee->id])
            ->with('status', __('hr::ui.messages.employee_created'));
    }

    public function edit(
        Request $request,
        string $employee,
        EmployeeLookup $employees,
        Navigation $navigation,
        Authorizer $authorizer,
        EmployeeDirectory $directory,
    ): View|RedirectResponse {
        $found = $this->mapErrors(static fn (): Employee => $employees->get($employee));

        if (! $found->isActive()) {
            return redirect()
                ->route('hr.employees.show', ['employee' => $found->id])
                ->withErrors(['hr' => __('hr::ui.messages.employee_read_only')]);
        }

        return view('hr::employees.edit', [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'employee' => $found,
            'departments' => $directory->departments(),
            'accounts' => $directory->accounts(),
        ]);
    }

    public function update(Request $request, string $employee, UpdateEmployee $updateEmployee, EmployeeRules $rules): RedirectResponse
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validate($rules->forWrite(false));
        $input = SaveEmployeeInput::normalize($validated);
        $this->mapErrors(static fn (): Employee => $updateEmployee($employee, $input));

        return redirect()
            ->route('hr.employees.show', ['employee' => $employee])
            ->with('status', __('hr::ui.messages.employee_updated'));
    }

    public function terminate(Request $request, string $employee, TerminateEmployee $terminateEmployee): RedirectResponse
    {
        /** @var array{termination_date: string, reason?: string|null} $input */
        $input = $request->validate([
            'termination_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $this->mapErrors(static fn (): Employee => $terminateEmployee($employee, $input['termination_date'], $input['reason'] ?? null));

        return redirect()
            ->route('hr.employees.show', ['employee' => $employee])
            ->with('status', __('hr::ui.messages.employee_terminated'));
    }

    public function storeChild(
        Request $request,
        string $employee,
        ManageEmployeeChildren $children,
        EmployeeRules $rules,
    ): RedirectResponse {
        /** @var array<string, mixed> $input */
        $input = $request->validate($rules->forChild(true));
        $this->mapErrors(static fn () => $children->add($employee, $input));

        return redirect()
            ->route('hr.employees.show', ['employee' => $employee, 'tab' => 'family'])
            ->with('status', __('hr::ui.messages.child_added'));
    }

    public function destroyChild(string $employee, string $child, ManageEmployeeChildren $children): RedirectResponse
    {
        $this->mapErrors(static function () use ($employee, $child, $children): void {
            $children->remove($employee, $child);
        });

        return redirect()
            ->route('hr.employees.show', ['employee' => $employee, 'tab' => 'family'])
            ->with('status', __('hr::ui.messages.child_removed'));
    }
}
