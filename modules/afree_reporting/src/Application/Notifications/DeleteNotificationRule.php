<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Notifications;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Reporting\Infrastructure\NotificationRule;
use Illuminate\Database\ConnectionInterface;

final class DeleteNotificationRule
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $ruleId): void
    {
        $this->database->transaction(function () use ($ruleId): void {
            /** @var NotificationRule $rule */
            $rule = NotificationRule::query()->findOrFail($ruleId);
            $snapshot = $rule->only(['name', 'type']);
            $rule->delete();

            $this->audit->record('reporting.rule.deleted', 'reporting_notification_rule', $ruleId, ['before' => $snapshot]);
        });
    }
}
