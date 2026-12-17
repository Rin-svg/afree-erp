<?php

declare(strict_types=1);

namespace Afree\Crm\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Crm\Application\AmountParser;
use Afree\Crm\Application\CreateOpportunity;
use Afree\Crm\Application\CrmUsers;
use Afree\Crm\Application\GetOpportunity;
use Afree\Crm\Application\ListActivities;
use Afree\Crm\Application\ListOpportunities;
use Afree\Crm\Application\LoseOpportunity;
use Afree\Crm\Application\MoveOpportunityStage;
use Afree\Crm\Application\UpdateOpportunity;
use Afree\Crm\Application\WinOpportunity;
use Afree\Crm\Domain\CrmClosed;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Domain\CrmNotFound;
use Afree\Crm\Domain\OpportunityStage;
use Afree\Crm\Http\CrmRules;
use Afree\Crm\Http\Web\Concerns\HandlesCrmWeb;
use Afree\Crm\Infrastructure\Lead;
use Afree\Partners\Contracts\PartnerDirectory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Web screens for opportunities. Thin controller: validation and view
 * mapping only, the business rules live in the use cases.
 */
final class OpportunityWebController
{
    use HandlesCrmWeb;

    public function index(
        Request $request,
        ListOpportunities $listOpportunities,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
    ): View {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
            'stage' => ['sometimes', 'nullable', 'string', Rule::in(OpportunityStage::values())],
        ]);

        $filters = [
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'stage' => is_string($input['stage'] ?? null) ? $input['stage'] : null,
        ];

        $opportunities = $listOpportunities([...$filters, 'per_page' => 25])->withQueryString();

        /** @var view-string $view */
        $view = 'crm::crm.opportunities.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'opportunities' => $opportunities,
            'filters' => $filters,
            'partners' => $this->partners($partners, collect($opportunities->items())->pluck('partner_id')),
        ]);
    }

    public function create(Request $request, Navigation $navigation, Authorizer $authorizer, AmountParser $amounts, PartnerDirectory $partners, CrmUsers $users): View
    {
        $leadId = $request->query('lead');
        $lead = is_string($leadId) && preg_match('/^[0-9a-fA-F-]{36}$/', $leadId) === 1
            ? Lead::query()->find($leadId)
            : null;

        /** @var view-string $view */
        $view = 'crm::crm.opportunities.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'opportunity' => null,
            'lead' => $lead instanceof Lead ? $lead : null,
            'defaultCurrency' => $amounts->defaultCurrency(),
            'customers' => $partners->searchCustomers(null, 100),
            'users' => $users->active(),
            'currentUserId' => $users->currentUserId(),
        ]);
    }

    public function store(Request $request, CreateOpportunity $createOpportunity): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(CrmRules::opportunity(required: true));

        try {
            $opportunity = $createOpportunity($input);
        } catch (CrmClosed|CrmInvalid $e) {
            return $this->failure($e);
        } catch (CrmNotFound $e) {
            return back()->withInput()->withErrors(['crm' => $e->getMessage()]);
        }

        return redirect()
            ->route('crm.opportunities.show', ['opportunity' => $opportunity->id])
            ->with('status', __('crm::ui.messages.opportunity_created'));
    }

    public function show(
        Request $request,
        string $opportunity,
        GetOpportunity $getOpportunity,
        ListActivities $listActivities,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
        CrmUsers $users,
    ): View {
        try {
            $found = $getOpportunity($opportunity);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        $abilities = $this->abilities($request, $authorizer);
        $lead = $found->lead_id !== null ? Lead::query()->find($found->lead_id) : null;

        /** @var view-string $view */
        $view = 'crm::crm.opportunities.show';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $abilities,
            'opportunity' => $found,
            'lead' => $lead instanceof Lead ? $lead : null,
            'activities' => $abilities['activities_read'] || $abilities['activities_manage'] ? $listActivities->forOpportunity($found->id) : collect(),
            'partners' => $this->partners($partners, [$found->partner_id]),
            'customers' => $partners->searchCustomers(null, 100),
            'users' => $users->active(),
            'currentUserId' => $users->currentUserId(),
        ]);
    }

    public function edit(
        Request $request,
        string $opportunity,
        GetOpportunity $getOpportunity,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
        CrmUsers $users,
    ): View|RedirectResponse {
        try {
            $found = $getOpportunity($opportunity);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        if (! $found->isOpen()) {
            return redirect()
                ->route('crm.opportunities.show', ['opportunity' => $found->id])
                ->withErrors(['crm' => __('crm::ui.messages.opportunity_read_only')]);
        }

        /** @var view-string $view */
        $view = 'crm::crm.opportunities.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'opportunity' => $found,
            'lead' => null,
            'defaultCurrency' => $found->currency,
            'customers' => $partners->searchCustomers(null, 100),
            'users' => $users->active(),
            'currentUserId' => $users->currentUserId(),
        ]);
    }

    public function update(Request $request, string $opportunity, UpdateOpportunity $updateOpportunity): RedirectResponse
    {
        $rules = CrmRules::opportunity(required: true);
        unset($rules['lead_id'], $rules['stage']);

        /** @var array<string, mixed> $input */
        $input = $request->validate($rules);

        try {
            $updateOpportunity($opportunity, $input);
        } catch (CrmClosed $e) {
            return redirect()->route('crm.opportunities.show', ['opportunity' => $opportunity])->withErrors(['crm' => $e->getMessage()]);
        } catch (CrmInvalid $e) {
            return $this->failure($e);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('crm.opportunities.show', ['opportunity' => $opportunity])
            ->with('status', __('crm::ui.messages.opportunity_updated'));
    }

    public function stage(Request $request, string $opportunity, MoveOpportunityStage $moveStage): RedirectResponse
    {
        /** @var array{stage: string} $input */
        $input = $request->validate(['stage' => ['required', 'string', Rule::in(OpportunityStage::openValues())]]);

        try {
            $moveStage($opportunity, $input['stage']);
        } catch (CrmClosed|CrmInvalid $e) {
            return $this->failure($e);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        return back()->with('status', __('crm::ui.messages.opportunity_moved', [
            'stage' => __('crm::ui.stage.'.$input['stage']),
        ]));
    }

    public function win(Request $request, string $opportunity, WinOpportunity $winOpportunity): RedirectResponse
    {
        /** @var array{partner_id?: string|null} $input */
        $input = $request->validate(['partner_id' => ['sometimes', 'nullable', 'uuid']]);

        try {
            $winOpportunity($opportunity, $input['partner_id'] ?? null);
        } catch (CrmClosed|CrmInvalid $e) {
            return $this->failure($e);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('crm.opportunities.show', ['opportunity' => $opportunity])
            ->with('status', __('crm::ui.messages.opportunity_won'));
    }

    public function lose(Request $request, string $opportunity, LoseOpportunity $loseOpportunity): RedirectResponse
    {
        /** @var array{reason: string} $input */
        $input = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            $loseOpportunity($opportunity, $input['reason']);
        } catch (CrmClosed|CrmInvalid $e) {
            return $this->failure($e);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('crm.opportunities.show', ['opportunity' => $opportunity])
            ->with('status', __('crm::ui.messages.opportunity_lost'));
    }
}
