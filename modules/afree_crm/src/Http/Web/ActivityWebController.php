<?php

declare(strict_types=1);

namespace Afree\Crm\Http\Web;

use Afree\Crm\Application\AddActivity;
use Afree\Crm\Application\CompleteActivity;
use Afree\Crm\Application\RemoveActivity;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Domain\CrmNotFound;
use Afree\Crm\Http\CrmRules;
use Afree\Crm\Http\Web\Concerns\HandlesCrmWeb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Activities added, completed or removed from the lead and opportunity pages. */
final class ActivityWebController
{
    use HandlesCrmWeb;

    public function storeForLead(Request $request, string $lead, AddActivity $addActivity): RedirectResponse
    {
        return $this->add($request, $addActivity, $lead, null);
    }

    public function storeForOpportunity(Request $request, string $opportunity, AddActivity $addActivity): RedirectResponse
    {
        return $this->add($request, $addActivity, null, $opportunity);
    }

    public function complete(string $activity, CompleteActivity $completeActivity): RedirectResponse
    {
        try {
            $completeActivity($activity);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        return back()->with('status', __('crm::ui.messages.activity_completed'));
    }

    public function destroy(string $activity, RemoveActivity $removeActivity): RedirectResponse
    {
        try {
            $removeActivity($activity);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        return back()->with('status', __('crm::ui.messages.activity_removed'));
    }

    private function add(Request $request, AddActivity $addActivity, ?string $lead, ?string $opportunity): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(CrmRules::activity());

        try {
            $addActivity($lead, $opportunity, $input);
        } catch (CrmInvalid $e) {
            return $this->failure($e);
        } catch (CrmNotFound $e) {
            $this->notFound($e);
        }

        return back()->with('status', __('crm::ui.messages.activity_added'));
    }
}
