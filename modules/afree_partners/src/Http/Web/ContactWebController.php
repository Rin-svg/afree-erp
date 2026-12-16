<?php

declare(strict_types=1);

namespace Afree\Partners\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Partners\Application\AddContact;
use Afree\Partners\Application\GetPartner;
use Afree\Partners\Application\RemoveContact;
use Afree\Partners\Application\UpdateContact;
use Afree\Partners\Domain\PartnerArchived;
use Afree\Partners\Domain\PartnerInvalid;
use Afree\Partners\Domain\PartnerNotFound;
use Afree\Partners\Domain\PartnerStatus;
use Afree\Partners\Http\Web\Concerns\HandlesPartnerWeb;
use Afree\Partners\Infrastructure\Contact;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Web screens for partner contacts. Thin controller: validation and view
 * mapping only, the business rules live in the use cases.
 */
final class ContactWebController
{
    use HandlesPartnerWeb;

    public function store(
        Request $request,
        string $partner,
        AddContact $addContact,
    ): RedirectResponse {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules());

        try {
            $addContact($partner, $input);
        } catch (PartnerArchived|PartnerInvalid $e) {
            return $this->failure($e);
        } catch (PartnerNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('partners.show', ['partner' => $partner])
            ->with('status', __('partners::ui.messages.contact_added'));
    }

    public function edit(
        Request $request,
        string $partner,
        string $contact,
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

        /** @var Contact $foundContact */
        $foundContact = Contact::query()
            ->where('partner_id', $found->id)
            ->findOrFail($contact);

        /** @var view-string $view */
        $view = 'partners::partners.contacts.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'partner' => $found,
            'contact' => $foundContact,
        ]);
    }

    public function update(
        Request $request,
        string $partner,
        string $contact,
        UpdateContact $updateContact,
    ): RedirectResponse {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules());

        try {
            $updateContact($partner, $contact, $input);
        } catch (PartnerArchived|PartnerInvalid $e) {
            return $this->failure($e);
        } catch (PartnerNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('partners.show', ['partner' => $partner])
            ->with('status', __('partners::ui.messages.contact_updated'));
    }

    public function destroy(
        string $partner,
        string $contact,
        RemoveContact $removeContact,
    ): RedirectResponse {
        try {
            $removeContact($partner, $contact);
        } catch (PartnerArchived|PartnerInvalid $e) {
            return $this->failure($e);
        } catch (PartnerNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('partners.show', ['partner' => $partner])
            ->with('status', __('partners::ui.messages.contact_removed'));
    }

    /**
     * @return array<string, list<string>>
     */
    private function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'job_title' => ['sometimes', 'nullable', 'string', 'max:100'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }
}
