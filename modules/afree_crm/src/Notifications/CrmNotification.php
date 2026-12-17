<?php

declare(strict_types=1);

namespace Afree\Crm\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail sent by the CRM: a record assigned to someone, a deal won or lost by
 * someone else.
 */
final class CrmNotification extends Notification
{
    use Queueable;

    /**
     * @param  string  $kind  assigned_lead, assigned_opportunity, assigned_activity, opportunity_won or opportunity_lost
     * @param  list<string>  $lines
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $subject,
        public readonly array $lines,
        public readonly ?string $actionUrl = null,
        public readonly ?string $actionLabel = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->subject($this->subject);

        foreach ($this->lines as $line) {
            $message->line($line);
        }

        if ($this->actionUrl !== null) {
            $message->action($this->actionLabel ?? $this->actionUrl, $this->actionUrl);
        }

        return $message;
    }

    /** @return array{kind: string, subject: string, lines: list<string>, action_url: string|null} */
    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'subject' => $this->subject, 'lines' => $this->lines, 'action_url' => $this->actionUrl];
    }
}
