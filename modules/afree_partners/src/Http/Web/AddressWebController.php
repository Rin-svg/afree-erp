<?php

declare(strict_types=1);

namespace Afree\Partners\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Partners\Application\AddAddress;
use Afree\Partners\Application\GetPartner;
use Afree\Partners\Application\RemoveAddress;
use Afree\Partners\Application\UpdateAddress;
use Afree\Partners\Domain\AddressType;
use Afree\Partners\Domain\PartnerArchived;
use Afree\Partners\Domain\PartnerInvalid;
use Afree\Partners\Domain\PartnerNotFound;
use Afree\Partners\Domain\PartnerStatus;
use Afree\Partners\Http\Web\Concerns\HandlesPartnerWeb;
use Afree\Partners\Infrastructure\Address;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Web screens for partner addresses. Thin controller: validation and view
 * mapping only, the business rules live in the use cases.
 */
final class AddressWebController
{
    use HandlesPartnerWeb;

    public function store(
        Request $request,
        string $partner,
        AddAddress $addAddress,
    ): RedirectResponse {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules());

        try {
            $addAddress($partner, $input);
        } catch (PartnerArchived|PartnerInvalid $e) {
            return $this->failure($e);
        } catch (PartnerNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('partners.show', ['partner' => $partner])
            ->with('status', __('partners::ui.messages.address_added'));
    }

    public function edit(
        Request $request,
        string $partner,
        string $address,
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

        /** @var Address $foundAddress */
        $foundAddress = Address::query()
            ->where('partner_id', $found->id)
            ->findOrFail($address);

        /** @var view-string $view */
        $view = 'partners::partners.addresses.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'partner' => $found,
            'address' => $foundAddress,
        ]);
    }

    public function update(
        Request $request,
        string $partner,
        string $address,
        UpdateAddress $updateAddress,
    ): RedirectResponse {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules());

        try {
            $updateAddress($partner, $address, $input);
        } catch (PartnerArchived|PartnerInvalid $e) {
            return $this->failure($e);
        } catch (PartnerNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('partners.show', ['partner' => $partner])
            ->with('status', __('partners::ui.messages.address_updated'));
    }

    public function destroy(
        string $partner,
        string $address,
        RemoveAddress $removeAddress,
    ): RedirectResponse {
        try {
            $removeAddress($partner, $address);
        } catch (PartnerArchived|PartnerInvalid $e) {
            return $this->failure($e);
        } catch (PartnerNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('partners.show', ['partner' => $partner])
            ->with('status', __('partners::ui.messages.address_removed'));
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(AddressType::values())],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'country' => ['required', 'string', 'size:2', 'alpha'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
