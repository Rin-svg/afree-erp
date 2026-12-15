<?php

declare(strict_types=1);

namespace Afree\Reporting\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alerte envoyée quand une règle de notification se déclenche
 * (« stock sous le seuil », « facture en retard »).
 */
final class ReportingAlert extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $ruleName,
        public readonly string $subject,
        public readonly string $message,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject)
            ->line($this->message)
            ->line('Règle : '.$this->ruleName);
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return ['rule' => $this->ruleName, 'subject' => $this->subject, 'message' => $this->message];
    }
}
