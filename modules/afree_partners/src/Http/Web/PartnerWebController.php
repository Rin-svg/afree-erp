<?php

declare(strict_types=1);

namespace Afree\Partners\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Partners\Application\ArchivePartner;
use Afree\Partners\Application\CreatePartner;
use Afree\Partners\Application\GetPartner;
use Afree\Partners\Application\ListPartners;
use Afree\Partners\Application\UpdatePartner;
use Afree\Partners\Domain\PartnerArchived;
use Afree\Partners\Domain\PartnerInvalid;
use Afree\Partners\Domain\PartnerNotFound;
use Afree\Partners\Domain\PartnerStatus;
use Afree\Partners\Http\Web\Concerns\HandlesPartnerWeb;
use Afree\Partners\Infrastructure\Address;
use Afree\Partners\Infrastructure\Contact;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Web screens for partners. Thin controller: validation and view mapping only,
 * the business rules live in the use cases.
 */
final class PartnerWebController
{
    use HandlesPartnerWeb;

    public function index(
        Request $request,
        ListPartners $listPartners,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(PartnerStatus::values())],
        ]);

        /** @var array{status: string|null, q: string|null, per_page: int, is_customer?: bool, is_supplier?: bool} $filters */
        $filters = [
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'per_page' => 25,
        ];

        if ($request->boolean('is_customer')) {
            $filters['is_customer'] = true;
        }

        if ($request->boolean('is_supplier')) {
            $filters['is_supplier'] = true;
        }

        /** @var view-string $view */
        $view = 'partners::partners.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'partners' => $listPartners($filters)->withQueryString(),
            'filters' => [
                'q' => $filters['q'],
                'status' => $filters['status'],
                'is_customer' => $request->boolean('is_customer'),
                'is_supplier' => $request->boolean('is_supplier'),
            ],
        ]);
    }

    public function create(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        /** @var view-string $view */
        $view = 'partners::partners.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'partner' => null,
        ]);
    }

    public function store(Request $request, CreatePartner $createPartner): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules());

        try {
            $partner = $createPartner($input);
        } catch (PartnerArchived|PartnerInvalid $e) {
            return $this->failure($e);
        } catch (PartnerNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('partners.show', ['partner' => $partner->id])
            ->with('status', __('partners::ui.messages.created'));
    }

    public function show(
        Request $request,
        string $partner,
        GetPartner $getPartner,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        try {
            $found = $getPartner($partner);
        } catch (PartnerNotFound $e) {
            $this->notFound($e);
        }

        $abilities = $this->abilities($request, $authorizer);

        $contacts = collect();
        if ($abilities['contacts_read'] || $abilities['contacts_manage']) {
            $contacts = Contact::query()
                ->where('partner_id', $found->id)
                ->orderByDesc('is_primary')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get();
        }

        $addresses = collect();
        if ($abilities['addresses_read'] || $abilities['addresses_manage']) {
            $addresses = Address::query()
                ->where('partner_id', $found->id)
                ->orderBy('type')
                ->orderByDesc('is_default')
                ->get();
        }

        /** @var view-string $view */
        $view = 'partners::partners.show';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $abilities,
            'partner' => $found,
            'contacts' => $contacts,
            'addresses' => $addresses,
        ]);
    }

    public function edit(
        Request $request,
        string $partner,
        GetPartner $getPartner,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View|RedirectResponse {
        try {
            $found = $getPartner($partner);
        } catch (PartnerNotFound $e) {
            $this->notFound($e);
        }

        if ($found->status === PartnerStatus::Archived->value) {
            return redirect()
                ->route('partners.show', ['partner' => $found->id])
                ->withErrors(['partner' => __('partners::ui.messages.archived_read_only')]);
        }

        /** @var view-string $view */
        $view = 'partners::partners.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'partner' => $found,
        ]);
    }

    public function update(
        Request $request,
        string $partner,
        UpdatePartner $updatePartner,
    ): RedirectResponse {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules());

        try {
            $updatePartner($partner, $input);
        } catch (PartnerArchived $e) {
            return redirect()
                ->route('partners.show', ['partner' => $partner])
                ->withErrors(['partner' => $e->getMessage()]);
        } catch (PartnerInvalid $e) {
            return $this->failure($e);
        } catch (PartnerNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('partners.show', ['partner' => $partner])
            ->with('status', __('partners::ui.messages.updated'));
    }

    public function archive(string $partner, ArchivePartner $archivePartner): RedirectResponse
    {
        try {
            $archivePartner($partner);
        } catch (PartnerNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('partners.show', ['partner' => $partner])
            ->with('status', __('partners::ui.messages.archived'));
    }

    /**
     * @return array<string, list<string>>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'is_customer' => ['sometimes', 'boolean'],
            'is_supplier' => ['sometimes', 'boolean'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'tax_number' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }
}
