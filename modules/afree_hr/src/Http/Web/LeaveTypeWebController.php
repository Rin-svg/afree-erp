<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Hr\Application\Leaves\LeaveTypeLookup;
use Afree\Hr\Application\Leaves\SaveLeaveType;
use Afree\Hr\Domain\LeaveTypeInvalid;
use Afree\Hr\Domain\LeaveTypeNotFound;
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
        /** @var view-string $view */
        $view = 'hr::leave-types.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'leaveTypes' => LeaveType::query()->orderBy('code')->get(),
        ]);
    }

    public function create(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        /** @var view-string $view */
        $view = 'hr::leave-types.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'leaveType' => null,
        ]);
    }

    public function store(Request $request, SaveLeaveType $saveLeaveType): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules());

        try {
            $saveLeaveType->create($input);
        } catch (LeaveTypeInvalid $e) {
            return $this->failure($e);
        }

        return redirect()
            ->route('hr.leave-types.index')
            ->with('status', __('hr::ui.messages.leave_type_created'));
    }

    public function edit(
        Request $request,
        string $leaveType,
        LeaveTypeLookup $leaveTypes,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        try {
            $found = $leaveTypes->get($leaveType);
        } catch (LeaveTypeNotFound $e) {
            $this->notFound($e);
        }

        /** @var view-string $view */
        $view = 'hr::leave-types.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'leaveType' => $found,
        ]);
    }

    public function update(Request $request, string $leaveType, SaveLeaveType $saveLeaveType): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules());

        try {
            $saveLeaveType->update($leaveType, $input);
        } catch (LeaveTypeNotFound $e) {
            $this->notFound($e);
        } catch (LeaveTypeInvalid $e) {
            return $this->failure($e);
        }

        return redirect()
            ->route('hr.leave-types.index')
            ->with('status', __('hr::ui.messages.leave_type_updated'));
    }

    /** @return array<string, list<string>> */
    private function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^[A-Za-z][A-Za-z0-9_]{1,31}$/'],
            'name' => ['required', 'string', 'max:120'],
            'is_paid' => ['sometimes', 'boolean'],
            'annual_allowance' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:366'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
