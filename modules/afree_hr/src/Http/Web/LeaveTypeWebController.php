<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Hr\Application\Leaves\LeaveTypeCatalog;
use Afree\Hr\Application\Leaves\ManageLeaveTypes;
use Afree\Hr\Http\Web\Concerns\HandlesHrWeb;
use Afree\Hr\Infrastructure\LeaveType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Écrans web des types de congé : liste, création et modification. */
final class LeaveTypeWebController
{
    use HandlesHrWeb;

    public function index(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        return view('hr::leave-types.index', [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'leaveTypes' => LeaveType::query()->orderBy('code')->get(),
        ]);
    }

    public function create(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        return view('hr::leave-types.create', [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'leaveType' => null,
        ]);
    }

    public function store(Request $request, ManageLeaveTypes $leaveTypes): RedirectResponse
    {
        $input = $this->validated($request, required: true);
        $this->mapErrors(static fn (): LeaveType => $leaveTypes->create($input));

        return redirect()
            ->route('hr.leave-types.index')
            ->with('status', __('hr::ui.messages.leave_type_created'));
    }

    public function edit(
        Request $request,
        string $leaveType,
        LeaveTypeCatalog $leaveTypes,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        $found = $this->mapErrors(static fn (): LeaveType => $leaveTypes->find($leaveType));

        return view('hr::leave-types.edit', [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'leaveType' => $found,
        ]);
    }

    public function update(Request $request, string $leaveType, ManageLeaveTypes $leaveTypes): RedirectResponse
    {
        $input = $this->validated($request, required: false);
        $this->mapErrors(static fn (): LeaveType => $leaveTypes->update($leaveType, $input));

        return redirect()
            ->route('hr.leave-types.index')
            ->with('status', __('hr::ui.messages.leave_type_updated'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $required): array
    {
        $mandatory = $required ? ['required'] : ['sometimes', 'required'];

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'code' => [...$mandatory, 'string', 'regex:/^[A-Za-z][A-Za-z0-9_]{1,31}$/'],
            'name' => [...$mandatory, 'string', 'max:120'],
            'is_paid' => ['sometimes', 'boolean'],
            'annual_allowance' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:366'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('annual_allowance', $input) && ($input['annual_allowance'] === null || $input['annual_allowance'] === '')) {
            $input['annual_allowance'] = null;
        }

        return $input;
    }
}
