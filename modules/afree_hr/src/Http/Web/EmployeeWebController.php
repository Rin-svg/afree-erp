<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Hr\Application\Employees\CreateEmployee;
use Afree\Hr\Application\Employees\EmployeeLookup;
use Afree\Hr\Application\Employees\TerminateEmployee;
use Afree\Hr\Application\Employees\UpdateEmployee;
use Afree\Hr\Domain\ContractType;
use Afree\Hr\Http\Web\Concerns\HandlesHrWeb;
use Afree\Hr\Infrastructure\Employee;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Écrans web de gestion des employés : créer, modifier et enregistrer la sortie. */
final class EmployeeWebController
{
    use HandlesHrWeb;

    public function create(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        return view('hr::employees.create', [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'employee' => null,
        ]);
    }

    public function store(Request $request, CreateEmployee $createEmployee): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: true));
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
        ]);
    }

    public function update(Request $request, string $employee, UpdateEmployee $updateEmployee): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: false));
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

    /** @return array<string, list<mixed>> */
    private function rules(bool $required): array
    {
        $mandatory = $required ? ['required'] : ['sometimes', 'required'];

        return [
            'matricule' => [...$mandatory, 'string', 'max:32', 'regex:/^[A-Za-z0-9][A-Za-z0-9_\/-]*$/'],
            'first_name' => [...$mandatory, 'string', 'max:120'],
            'last_name' => [...$mandatory, 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'job_title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'department' => ['sometimes', 'nullable', 'string', 'max:120'],
            'hire_date' => [...$mandatory, 'date_format:Y-m-d'],
            'contract_type' => [...$mandatory, 'string', Rule::in(ContractType::values())],
        ];
    }
}
