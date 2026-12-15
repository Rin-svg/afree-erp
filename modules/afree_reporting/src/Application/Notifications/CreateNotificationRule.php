<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Notifications;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Reporting\Domain\NotificationRuleType;
use Afree\Reporting\Infrastructure\NotificationRule;
use Illuminate\Database\ConnectionInterface;

final class CreateNotificationRule
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(array $data): NotificationRule
    {
        return $this->database->transaction(function () use ($data): NotificationRule {
            $rule = NotificationRule::query()->create([
                'name' => $data['name'],
                'type' => $data['type'],
                // Le seuil ne concerne que les règles de stock.
                'threshold' => $data['type'] === NotificationRuleType::StockBelowThreshold->value ? ($data['threshold'] ?? null) : null,
                'recipient_user_id' => $data['recipient_user_id'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->audit->record('reporting.rule.created', 'reporting_notification_rule', $rule->id, [
                'after' => $rule->only(['name', 'type', 'threshold', 'recipient_user_id', 'is_active']),
            ]);

            return $rule->refresh();
        });
    }
}
