<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Catalog\Contracts\Dto\TaxRateSummary;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * VAT rate in percent ("19.2500"). Internal to afree_catalog.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $code
 * @property string $name
 * @property string $rate
 * @property bool $is_default
 */
final class TaxRate extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'catalog_tax_rates';

    protected $fillable = ['code', 'name', 'rate', 'is_default'];

    protected $casts = [
        'rate' => 'decimal:4',
        'is_default' => 'boolean',
    ];

    public function toSummary(): TaxRateSummary
    {
        return new TaxRateSummary($this->id, $this->code, $this->name, (string) $this->rate, $this->is_default);
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'rate' => (string) $this->rate,
            'is_default' => $this->is_default,
        ];
    }
}
