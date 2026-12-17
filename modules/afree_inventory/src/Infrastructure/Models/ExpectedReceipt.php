<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure\Models;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Inventory\Domain\ExpectedReceiptStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Marchandise attendue dans un entrepôt (commande fournisseur passée, pas encore
 * reçue). Interne à afree_inventory.
 *
 * @property string $id
 * @property string $warehouse_id
 * @property string $product_id
 * @property string $quantity
 * @property string|null $reference
 * @property Carbon|null $expected_on
 * @property ExpectedReceiptStatus $status
 * @property string|null $movement_id
 * @property Carbon|null $received_at
 * @property string|null $received_by
 * @property string|null $created_by
 * @property Carbon $created_at
 */
final class ExpectedReceipt extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'inventory_expected_receipts';

    protected $fillable = [
        'warehouse_id', 'product_id', 'quantity', 'reference', 'expected_on',
        'status', 'movement_id', 'received_at', 'received_by', 'created_by',
    ];

    protected $casts = [
        'status' => ExpectedReceiptStatus::class,
        'expected_on' => 'date',
        'received_at' => 'datetime',
    ];
}
