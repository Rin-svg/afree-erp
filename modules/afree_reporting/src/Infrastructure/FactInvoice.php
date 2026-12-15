<?php

declare(strict_types=1);

namespace Afree\Reporting\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Une facture émise. Seul is_overdue peut être mis à jour (billing.invoice_overdue.v1).
 * Interne à afree_reporting. Table remplie uniquement par les listeners (événements).
 */
final class FactInvoice extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    public $timestamps = false;

    protected $table = 'reporting_fact_invoices';

    protected $fillable = ['message_id', 'invoice_id', 'invoice_number', 'customer_id', 'customer_name', 'issued_on', 'due_on', 'total_incl_tax', 'currency', 'is_overdue', 'recorded_at'];

    protected $casts = ['total_incl_tax' => 'decimal:2', 'is_overdue' => 'boolean', 'recorded_at' => 'datetime'];
}
