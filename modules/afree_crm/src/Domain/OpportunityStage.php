<?php

declare(strict_types=1);

namespace Afree\Crm\Domain;

/**
 * Stages of the sales pipeline, in order. The four first stages are open;
 * "won" and "lost" close the opportunity, which then becomes read-only.
 */
enum OpportunityStage: string
{
    case Prospecting = 'prospecting';
    case Qualification = 'qualification';
    case Proposal = 'proposal';
    case Negotiation = 'negotiation';
    case Won = 'won';
    case Lost = 'lost';

    public function isOpen(): bool
    {
        return $this !== self::Won && $this !== self::Lost;
    }

    /** Probability (in percent) suggested when the opportunity enters this stage. */
    public function defaultProbability(): int
    {
        return match ($this) {
            self::Prospecting => 10,
            self::Qualification => 25,
            self::Proposal => 50,
            self::Negotiation => 75,
            self::Won => 100,
            self::Lost => 0,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $stage): string => $stage->value, self::cases());
    }

    /** @return list<self> */
    public static function openStages(): array
    {
        return [self::Prospecting, self::Qualification, self::Proposal, self::Negotiation];
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return array_map(static fn (self $stage): string => $stage->value, self::openStages());
    }
}
