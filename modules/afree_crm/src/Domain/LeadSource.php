<?php

declare(strict_types=1);

namespace Afree\Crm\Domain;

/** Where a lead comes from, used to measure the acquisition channels. */
enum LeadSource: string
{
    case Website = 'website';
    case Referral = 'referral';
    case Event = 'event';
    case ColdCall = 'cold_call';
    case SocialMedia = 'social_media';
    case Other = 'other';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $source): string => $source->value, self::cases());
    }
}
