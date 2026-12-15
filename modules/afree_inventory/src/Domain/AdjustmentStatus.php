<?php

declare(strict_types=1);

namespace Afree\Inventory\Domain;

/**
 * Life of a physical inventory: counted as a draft, then either validated
 * (the differences become stock movements) or cancelled. Validated and
 * cancelled adjustments can no longer change.
 */
enum AdjustmentStatus: string
{
    case Draft = 'draft';
    case Validated = 'validated';
    case Cancelled = 'cancelled';
}
