<?php

declare(strict_types=1);

namespace Afree\Crm\Domain;

/**
 * Life cycle of a lead. "new", "contacted" and "qualified" are open: the lead
 * can still be edited. "converted" and "disqualified" are final: the lead
 * becomes read-only and is never deleted, so history keeps working.
 */
enum LeadStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case Converted = 'converted';
    case Disqualified = 'disqualified';

    public function isOpen(): bool
    {
        return ! $this->isFinal();
    }

    public function isFinal(): bool
    {
        return $this === self::Converted || $this === self::Disqualified;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }

    /**
     * Statuses a user may set by hand on an open lead.
     *
     * @return list<string>
     */
    public static function openValues(): array
    {
        return [self::New->value, self::Contacted->value, self::Qualified->value];
    }
}
