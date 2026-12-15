<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Notifications;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Reporting\Infrastructure\NotificationRule;
use Illuminate\Database\ConnectionInterface;

final class UpdateNotificationRule
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $ruleId, array $data): NotificationRule
    {
        return $this->database->transaction(function () use ($ruleId, $data): NotificationRule {
            /** @var NotificationRule $rule */
            $rule = NotificationRule::query()->findOrFail($ruleId);
            $before = $rule->only(array_keys($data));
            $rule->fill($data)->save();

            $this->audit->record('reporting.rule.updated', 'reporting_notification_rule', $rule->id, [
                'before' => $before,
                'after' => $rule->only(array_keys($data)),
            ]);

            return $rule;
        });
    }
}
