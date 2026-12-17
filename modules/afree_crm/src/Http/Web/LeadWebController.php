<?php

declare(strict_types=1);

namespace Afree\Crm\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Crm\Application\ConvertLead;
use Afree\Crm\Application\CreateLead;
use Afree\Crm\Application\CrmUsers;
use Afree\Crm\Application\DisqualifyLead;
use Afree\Crm\Application\GetLead;
use Afree\Crm\Application\ListActivities;
use Afree\Crm\Application\ListLeads;
use Afree\Crm\Application\UpdateLead;
use Afree\Crm\Domain\CrmClosed;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Domain\CrmNotFound;
use Afree\Crm\Domain\LeadSource;
use Afree\Crm\Domain\LeadStatus;
use Afree\Crm\Http\CrmRules;
use Afree\Crm\Http\Web\Concerns\HandlesCrmWeb;
use Afree\Crm\Infrastructure\Opportunity;
use Afree\Partners\Contracts\PartnerDirectory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Web screens for leads. Thin controller: validation and view mapping only,
 * the business rules live in the use cases.
 */
final class LeadWebController
{
    use HandlesCrmWeb;

    public function index(Request $request, ListLeads $listLeads, Navigation $navigation, Authorizer $authorizer): View
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(LeadStatus::values())],
            'source' => ['sometimes', 'nullable', 'string', Rule::in(LeadSource::values())],
        ]);

        $filters = [
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
            'source' => is_string($input['source'] ?? null) ? $input['source'] : null,
        ];

        /** @var view-string $view */
        $view = 'crm::crm.leads.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'leads' => $listLeads([...$filters, 'per_page' => 25])->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request, Navigation $navigation, Authorizer $authorizer, CrmUsers $users): View
    {
        /** @var view-string $view */
        $view = 'crm::crm.leads.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'lead' => null,
            'users' => $users->active(),
            'currentUserId' => $users->currentUserId(),
        ]);
    }

    public function store(Request $request, CreateLead $createLead): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(CrmRules::lead(required: true));

        try {
            $lead = $createLead($input);
        } catch (CrmInvalid $e) {
            return $this->failure($e);
        }

        return redirect()
            ->route('crm.leads.show', ['lead' => $lead->id])
            ->with('status', __('crm::ui.messages.lead_created'));
    }

    public function show(
        Request $request,
        string $lead,
        GetLead $getLead,
        ListActivities $listActivities,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
        CrmUsers $users,
    ): View {
        try {
            $found = $getLead($lead);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        $abilities = $this->abilities($request, $authorizer);
        $opportunities = $abilities['opportunities_read']
            ? Opportunity::query()->where('lead_id', $found->id)->orderByDesc('created_at')->orderBy('id')->get()
            : collect();

        /** @var view-string $view */
        $view = 'crm::crm.leads.show';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $abilities,
            'lead' => $found,
            'opportunities' => $opportunities,
            'activities' => $abilities['activities_read'] || $abilities['activities_manage'] ? $listActivities->forLead($found->id) : collect(),
            'partners' => $this->partners($partners, [$found->partner_id, ...$opportunities->pluck('partner_id')]),
            'customers' => $partners->searchCustomers(null, 100),
            'users' => $users->active(),
            'currentUserId' => $users->currentUserId(),
        ]);
    }

    public function edit(
        Request $request,
        string $lead,
        GetLead $getLead,
        Navigation $navigation,
        Authorizer $authorizer,
        CrmUsers $users,
    ): View|RedirectResponse {
        try {
            $found = $getLead($lead);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        if (! $found->isOpen()) {
            return redirect()
                ->route('crm.leads.show', ['lead' => $found->id])
                ->withErrors(['crm' => __('crm::ui.messages.lead_read_only')]);
        }

        /** @var view-string $view */
        $view = 'crm::crm.leads.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'lead' => $found,
            'users' => $users->active(),
            'currentUserId' => $users->currentUserId(),
        ]);
    }

    public function update(Request $request, string $lead, UpdateLead $updateLead): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(CrmRules::lead(required: true));

        try {
            $updateLead($lead, $input);
        } catch (CrmClosed $e) {
            return redirect()->route('crm.leads.show', ['lead' => $lead])->withErrors(['crm' => $e->getMessage()]);
        } catch (CrmInvalid $e) {
            return $this->failure($e);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('crm.leads.show', ['lead' => $lead])
            ->with('status', __('crm::ui.messages.lead_updated'));
    }

    public function convert(Request $request, string $lead, ConvertLead $convertLead): RedirectResponse
    {
        /** @var array{partner_id: string, create_opportunity?: bool|string|null, opportunity_title?: string|null, opportunity_amount?: string|null} $input */
        $input = $request->validate([
            'partner_id' => ['required', 'uuid'],
            'create_opportunity' => ['sometimes', 'boolean'],
            'opportunity_title' => ['nullable', 'required_if_accepted:create_opportunity', 'string', 'max:255'],
            'opportunity_amount' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
        ]);

        $opportunity = $request->boolean('create_opportunity')
            ? ['title' => $input['opportunity_title'] ?? '', 'amount' => $input['opportunity_amount'] ?? null]
            : null;

        try {
            $result = $convertLead($lead, $input['partner_id'], $opportunity);
        } catch (CrmClosed|CrmInvalid $e) {
            return $this->failure($e);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        if ($result['opportunity'] !== null) {
            return redirect()
                ->route('crm.opportunities.show', ['opportunity' => $result['opportunity']->id])
                ->with('status', __('crm::ui.messages.lead_converted_with_opportunity'));
        }

        return redirect()
            ->route('crm.leads.show', ['lead' => $lead])
            ->with('status', __('crm::ui.messages.lead_converted'));
    }

    public function disqualify(Request $request, string $lead, DisqualifyLead $disqualifyLead): RedirectResponse
    {
        /** @var array{reason: string} $input */
        $input = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            $disqualifyLead($lead, $input['reason']);
        } catch (CrmClosed|CrmInvalid $e) {
            return $this->failure($e);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('crm.leads.show', ['lead' => $lead])
            ->with('status', __('crm::ui.messages.lead_disqualified'));
    }
}
