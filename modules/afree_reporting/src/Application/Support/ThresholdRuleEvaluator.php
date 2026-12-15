<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Support;

use InvalidArgumentException;

final class ThresholdRuleEvaluator
{
public const RULE_STOCK_BELOW_THRESHOLD = 'stock_below_threshold';
public const RULE_INVOICE_OVERDUE = 'invoice_overdue';

public function shouldTriggerStockAlert(float|int $availableQuantity, float|int $threshold): bool
{
if ($threshold < 0) {
throw new InvalidArgumentException('Stock threshold cannot be negative.');
}

return $availableQuantity < $threshold;
}

public function shouldTriggerInvoiceOverdueAlert(int $daysOverdue, int $minimumDays = 0): bool
{
if ($minimumDays < 0) {
throw new InvalidArgumentException('Minimum overdue days cannot be negative.');
}

return $daysOverdue > $minimumDays;
}
}
