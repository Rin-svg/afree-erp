<?php

declare(strict_types=1);

namespace Afree\Billing\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Organization-scoped lock row serializing invoices created from one order.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $source_type
 * @property string $source_order_id
 */
final class BillingInvoiceSource extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreebilling_invoice_source';

    protected $fillable = ['source_type', 'source_order_id'];
}
