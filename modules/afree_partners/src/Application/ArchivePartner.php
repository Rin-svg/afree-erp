<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Partners\Contracts\Events\PartnerArchived as PartnerArchivedEvent;
use Afree\Partners\Domain\PartnerNotFound;
use Afree\Partners\Domain\PartnerStatus;
use Afree\Partners\Infrastructure\Partner;
use Illuminate\Database\ConnectionInterface;

/**
 * Archives a partner: it stays in the database, keeps its history, and simply
 * becomes read-only. Archiving an already archived partner is a no-op.
 */
final class ArchivePartner
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $partnerId): Partner
    {
        return $this->database->transaction(function () use ($partnerId): Partner {
            /** @var Partner|null $partner */
            $partner = Partner::query()->find($partnerId);

            if ($partner === null) {
                throw PartnerNotFound::withId($partnerId);
            }

            if ($partner->status === PartnerStatus::Archived->value) {
                return $partner;
            }

            $partner->status = PartnerStatus::Archived->value;
            $partner->save();

            $this->events->publish(new PartnerArchivedEvent($partner->id, $partner->name));

            $this->audit->record('partners.partner.archived', 'afreepartners_partner', $partner->id, [
                'before' => ['status' => PartnerStatus::Active->value],
                'after' => ['status' => PartnerStatus::Archived->value],
            ]);

            return $partner;
        });
    }
}
