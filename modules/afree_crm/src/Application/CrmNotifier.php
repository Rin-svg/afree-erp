<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Notifications\NotificationSender;
use Afree\Crm\Infrastructure\Activity;
use Afree\Crm\Infrastructure\Lead;
use Afree\Crm\Infrastructure\Opportunity;
use Afree\Crm\Notifications\CrmNotification;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Route;

/**
 * Sends the CRM e-mails through the core's NotificationSender contract. A
 * user is never told about their own action, and the e-mail leaves only
 * after the transaction commits, so a rolled-back change sends nothing.
 */
final class CrmNotifier
{
    public function __construct(
        private readonly NotificationSender $sender,
        private readonly CrmUsers $users,
        private readonly ConnectionInterface $database,
    ) {}

    public function leadAssigned(Lead $lead): void
    {
        $this->notifyOther($lead->owner_user_id, new CrmNotification(
            'assigned_lead',
            __('crm::notifications.assigned_lead.subject', ['name' => $lead->name]),
            [__('crm::notifications.assigned_lead.line', ['name' => $lead->name, 'company' => $lead->company_name ?? '—'])],
            $this->url('crm.leads.show', ['lead' => $lead->id]),
            __('crm::notifications.open_lead'),
        ));
    }

    public function opportunityAssigned(Opportunity $opportunity): void
    {
        $this->notifyOther($opportunity->owner_user_id, new CrmNotification(
            'assigned_opportunity',
            __('crm::notifications.assigned_opportunity.subject', ['title' => $opportunity->title]),
            [__('crm::notifications.assigned_opportunity.line', ['title' => $opportunity->title, 'amount' => $opportunity->money()->amount().' '.$opportunity->currency])],
            $this->url('crm.opportunities.show', ['opportunity' => $opportunity->id]),
            __('crm::notifications.open_opportunity'),
        ));
    }

    public function activityAssigned(Activity $activity, string $about): void
    {
        $lines = [__('crm::notifications.assigned_activity.line', [
            'type' => __('crm::ui.activity_type.'.$activity->type),
            'subject' => $activity->subject,
            'about' => $about,
        ])];

        if ($activity->due_at !== null) {
            $lines[] = __('crm::notifications.due_at', ['date' => $activity->due_at->format('d/m/Y H:i')]);
        }

        $this->notifyOther($activity->assigned_user_id, new CrmNotification(
            'assigned_activity',
            __('crm::notifications.assigned_activity.subject', ['subject' => $activity->subject]),
            $lines,
            $this->activityUrl($activity),
            __('crm::notifications.open_record'),
        ));
    }

    public function opportunityClosed(Opportunity $opportunity): void
    {
        $won = $opportunity->stage === 'won';
        $lines = [__('crm::notifications.opportunity_'.($won ? 'won' : 'lost').'.line', [
            'title' => $opportunity->title,
            'amount' => $opportunity->money()->amount().' '.$opportunity->currency,
        ])];

        if (! $won && $opportunity->lost_reason !== null) {
            $lines[] = __('crm::notifications.reason', ['reason' => $opportunity->lost_reason]);
        }

        $this->notifyOther($opportunity->owner_user_id, new CrmNotification(
            $won ? 'opportunity_won' : 'opportunity_lost',
            __('crm::notifications.opportunity_'.($won ? 'won' : 'lost').'.subject', ['title' => $opportunity->title]),
            $lines,
            $this->url('crm.opportunities.show', ['opportunity' => $opportunity->id]),
            __('crm::notifications.open_opportunity'),
        ));
    }

    private function notifyOther(?string $userId, CrmNotification $notification): void
    {
        if ($userId === null || $userId === $this->users->currentUserId()) {
            return;
        }

        $this->send($userId, $notification);
    }

    private function send(string $userId, CrmNotification $notification): void
    {
        $user = $this->users->find($userId);

        if ($user === null) {
            return;
        }

        $deliver = fn () => $this->sender->send((new AnonymousNotifiable)->route('mail', [$user['email'] => $user['name']]), $notification);

        if ($this->database instanceof Connection && $this->database->transactionLevel() > 0) {
            $this->database->afterCommit($deliver);
        } else {
            $deliver();
        }
    }

    private function activityUrl(Activity $activity): ?string
    {
        return $activity->lead_id !== null
            ? $this->url('crm.leads.show', ['lead' => $activity->lead_id])
            : $this->url('crm.opportunities.show', ['opportunity' => (string) $activity->opportunity_id]);
    }

    /** @param array<string, string> $parameters */
    private function url(string $route, array $parameters): ?string
    {
        return Route::has($route) ? route($route, $parameters) : null;
    }
}
