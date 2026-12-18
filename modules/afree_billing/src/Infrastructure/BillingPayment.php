<?php

declare(strict_types=1);

namespace Afree\Billing\Infrastructure;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $invoice_id
 * @property string $number
 * @property string $amount
 * @property string $currency
 * @property string $method
 * @property string|null $reference
 * @property Carbon $received_on
 */
final class BillingPayment extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreebilling_payment';

    protected $fillable = [
        'invoice_id', 'number', 'amount', 'currency', 'method', 'reference', 'received_on',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'received_on' => 'date',
    ];

    public function money(): Money
    {
        return Money::of((string) $this->amount, $this->currency);
    }
}
