<?php

declare(strict_types=1);

namespace Afree\Purchase\Domain;

enum PurchaseOrderStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case PartiallyReceived = 'partially_received';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::PendingApproval => 'En attente d\'approbation',
            self::Approved => 'Approuvée',
            self::Rejected => 'Rejetée',
            self::PartiallyReceived => 'Partiellement reçue',
            self::Received => 'Reçue',
            self::Cancelled => 'Annulée',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [
            self::Draft,
            self::PendingApproval,
            self::Approved,
            self::PartiallyReceived,
        ], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Rejected, self::Received, self::Cancelled], true);
    }
}
