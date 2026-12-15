<?php

declare(strict_types=1);

namespace Afree\Service\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Identity\User;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Service\Application\ApproveIntervention;
use Afree\Service\Application\ChangeInterventionStatus;
use Afree\Service\Application\CreateIntervention;
use Afree\Service\Application\ListInterventions;
use Afree\Service\Application\RecordMaterial;
use Afree\Service\Application\RecordWorkLog;
use Afree\Service\Application\UpdateIntervention;
use Afree\Service\Domain\InterventionRuleViolation;
use Afree\Service\Domain\InterventionStatus;
use Afree\Service\Infrastructure\Intervention;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class InterventionWebController
{
    public function index(
        Request $request,
        ListInterventions $list,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
    ): View {
        /** @var array{q?: string|null, status?: string|null} $input */
        $input = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:160'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(array_column(InterventionStatus::cases(), 'value'))],
        ]);
        $status = is_string($input['status'] ?? null) && $input['status'] !== ''
            ? InterventionStatus::tryFrom($input['status'])
            : null;
        $interventions = $list([
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'status' => $status,
            'per_page' => 25,
        ])->withQueryString();

        $partnerNames = [];
        foreach ($interventions->items() as $intervention) {
            $partnerNames[$intervention->partner_id] = $partners->lookup($intervention->partner_id)?->name;
        }

        /** @var view-string $view */
        $view = 'service::interventions.index';

        return view($view, [
            'navigation' => $navigation->for($request->user()),
            'abilities' => $this->abilities($request, $authorizer),
            'interventions' => $interventions,
            'partnerNames' => $partnerNames,
            'filters' => [
                'q' => $input['q'] ?? '',
                'status' => $status instanceof InterventionStatus ? $status->value : '',
            ],
        ]);
    }

    public function create(Request $request, Navigation $navigation, PartnerDirectory $partners): View
    {
        $search = $request->query('partner_q');

        /** @var view-string $view */
        $view = 'service::interventions.create';

        return view($view, [
            'navigation' => $navigation->for($request->user()),
            'intervention' => null,
            'partners' => $partners->searchCustomers(is_string($search) ? $search : null, 100),
            'partnerSearch' => is_string($search) ? $search : '',
            'technicians' => $this->technicians($this->currentUser($request)),
        ]);
    }

    public function store(Request $request, CreateIntervention $create): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules());

        try {
            $intervention = $create($input, $this->currentUser($request)->id);
        } catch (InterventionRuleViolation $exception) {
            return $this->failure($exception);
        }

        return redirect()
            ->route('service.interventions.show', ['intervention' => $intervention->id])
            ->with('status', __('service::ui.messages.created'));
    }

    public function show(
        Request $request,
        string $intervention,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
    ): View {
        $record = Intervention::query()->findOrFail($intervention);
        $user = $this->currentUser($request);
        $partner = $partners->lookup($record->partner_id);
        $technicianName = $record->technician_id === null
            ? null
            : User::query()
                ->whereKey($record->technician_id)
                ->where('organization_id', $user->organization_id)
                ->value('name');

        /** @var view-string $view */
        $view = 'service::interventions.show';

        return view($view, [
            'navigation' => $navigation->for($user),
            'abilities' => $this->abilities($request, $authorizer),
            'intervention' => $record,
            'customerName' => $partner === null
                ? __('service::ui.common.unknown_customer')
                : $partner->name,
            'technicianName' => $technicianName,
            'workLogs' => $record->workLogs,
            'materials' => $record->materials,
        ]);
    }

    public function edit(
        Request $request,
        string $intervention,
        Navigation $navigation,
        PartnerDirectory $partners,
    ): View {
        $record = Intervention::query()->findOrFail($intervention);
        abort_unless($record->status === InterventionStatus::Planned, 409);

        /** @var view-string $view */
        $view = 'service::interventions.edit';
        $partnerOptions = $partners->searchCustomers(null, 100);
        $currentPartner = $partners->lookup($record->partner_id);
        if (
            $currentPartner !== null
            && $currentPartner->status === 'active'
            && ! in_array($currentPartner->id, array_map(
                static fn ($partner): string => $partner->id,
                $partnerOptions,
            ), true)
        ) {
            $partnerOptions[] = $currentPartner;
        }

        return view($view, [
            'navigation' => $navigation->for($request->user()),
            'intervention' => $record,
            'partners' => $partnerOptions,
            'partnerSearch' => '',
            'technicians' => $this->technicians($this->currentUser($request)),
        ]);
    }

    public function update(Request $request, string $intervention, UpdateIntervention $update): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules());

        try {
            $record = $update($intervention, $input);
        } catch (InterventionRuleViolation $exception) {
            return $this->failure($exception);
        }

        return redirect()
            ->route('service.interventions.show', ['intervention' => $record->id])
            ->with('status', __('service::ui.messages.updated'));
    }

    public function start(string $intervention, ChangeInterventionStatus $change): RedirectResponse
    {
        return $this->changeStatus($intervention, InterventionStatus::InProgress, $change);
    }

    public function cancel(string $intervention, ChangeInterventionStatus $change): RedirectResponse
    {
        return $this->changeStatus($intervention, InterventionStatus::Cancelled, $change);
    }

    public function complete(
        Request $request,
        string $intervention,
        ChangeInterventionStatus $change,
    ): RedirectResponse {
        /** @var array{completion_summary: string} $input */
        $input = $request->validate([
            'completion_summary' => ['required', 'string', 'max:5000'],
        ]);

        return $this->changeStatus($intervention, InterventionStatus::Completed, $change, $input['completion_summary']);
    }

    public function recordWork(
        Request $request,
        string $intervention,
        RecordWorkLog $record,
    ): RedirectResponse {
        /** @var array{description: string, duration_minutes: int|string} $input */
        $input = $request->validate([
            'description' => ['required', 'string', 'max:5000'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        try {
            $record(
                $intervention,
                $this->currentUser($request)->id,
                $input['description'],
                (int) $input['duration_minutes'],
            );
        } catch (InterventionRuleViolation $exception) {
            return $this->failure($exception);
        }

        return back()->with('status', __('service::ui.messages.work_recorded'));
    }

    public function recordMaterial(
        Request $request,
        string $intervention,
        RecordMaterial $record,
    ): RedirectResponse {
        /** @var array{label: string, quantity: string, unit?: string|null} $input */
        $input = $request->validate([
            'label' => ['required', 'string', 'max:160'],
            'quantity' => ['required', 'regex:/\A\d{1,11}(?:\.\d{1,3})?\z/', 'not_in:0,0.0,0.00,0.000'],
            'unit' => ['nullable', 'string', 'max:32'],
        ]);

        try {
            $record(
                $intervention,
                $this->currentUser($request)->id,
                $input['label'],
                $input['quantity'],
                $input['unit'] ?? null,
            );
        } catch (InterventionRuleViolation $exception) {
            return $this->failure($exception);
        }

        return back()->with('status', __('service::ui.messages.material_recorded'));
    }

    public function approve(
        Request $request,
        string $intervention,
        ApproveIntervention $approve,
    ): RedirectResponse {
        /** @var array{customer_approval_name: string} $input */
        $input = $request->validate([
            'customer_approval_name' => ['required', 'string', 'max:160'],
        ]);

        try {
            $approve($intervention, $this->currentUser($request)->id, $input['customer_approval_name']);
        } catch (InterventionRuleViolation $exception) {
            return $this->failure($exception);
        }

        return back()->with('status', __('service::ui.messages.approved'));
    }

    private function changeStatus(
        string $intervention,
        InterventionStatus $status,
        ChangeInterventionStatus $change,
        ?string $summary = null,
    ): RedirectResponse {
        try {
            $record = $change($intervention, $status, $summary);
        } catch (InterventionRuleViolation $exception) {
            return $this->failure($exception);
        }

        return redirect()
            ->route('service.interventions.show', ['intervention' => $record->id])
            ->with('status', __('service::ui.messages.status_changed'));
    }

    private function failure(InterventionRuleViolation $exception): RedirectResponse
    {
        return back()
            ->withInput()
            ->withErrors([$exception->field => __('service::ui.'.$exception->translationKey)]);
    }

    /** @return array<string, bool> */
    private function abilities(Request $request, Authorizer $authorizer): array
    {
        $user = $request->user();

        return [
            'create' => $authorizer->allows($user, 'service.intervention.create'),
            'update' => $authorizer->allows($user, 'service.intervention.update'),
            'start' => $authorizer->allows($user, 'service.intervention.start'),
            'complete' => $authorizer->allows($user, 'service.intervention.complete'),
            'cancel' => $authorizer->allows($user, 'service.intervention.cancel'),
            'approve' => $authorizer->allows($user, 'service.intervention.approve'),
            'work_log' => $authorizer->allows($user, 'service.work_log.manage'),
            'material' => $authorizer->allows($user, 'service.material.manage'),
        ];
    }

    /** @return Collection<int, User> */
    private function technicians(User $user): Collection
    {
        return User::query()
            ->where('organization_id', $user->organization_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function currentUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /** @return array<string, list<string>> */
    private function rules(): array
    {
        return [
            'partner_id' => ['required', 'uuid'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'scheduled_at' => ['nullable', 'date'],
            'technician_id' => ['nullable', 'uuid'],
        ];
    }
}
