<?php

declare(strict_types=1);

namespace Afree\Crm\Infrastructure;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Crm\Domain\OpportunityStage;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Potential deal followed in the pipeline. Internal to afree_crm: other
 * modules use the public OpportunityDirectory contract instead.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $title
 * @property string|null $lead_id
 * @property string|null $partner_id
 * @property string $stage
 * @property string $amount numeric(14,2) as a decimal string
 * @property string $currency
 * @property int $probability
 * @property Carbon|null $expected_close_date
 * @property string|null $notes
 * @property Carbon|null $closed_at
 * @property string|null $lost_reason
 * @property string|null $owner_user_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class Opportunity extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreecrm_opportunity';

    protected $fillable = [
        'title', 'lead_id', 'partner_id', 'stage', 'amount', 'currency', 'probability',
        'expected_close_date', 'notes', 'closed_at', 'lost_reason', 'owner_user_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'probability' => 'integer',
        'expected_close_date' => 'date',
        'closed_at' => 'datetime',
    ];

    public function money(): Money
    {
        return Money::of((string) $this->amount, $this->currency);
    }

    /** Amount weighted by the probability, rounded half up to the cent. */
    public function weightedMoney(): Money
    {
        $factor = sprintf('%d.%02d', intdiv($this->probability, 100), $this->probability % 100);

        return $this->money()->multipliedBy($factor);
    }

    public function isOpen(): bool
    {
        return OpportunityStage::from($this->stage)->isOpen();
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'lead_id' => $this->lead_id,
            'partner_id' => $this->partner_id,
            'stage' => $this->stage,
            'amount' => $this->money()->amount(),
            'currency' => $this->currency,
            'probability' => $this->probability,
            'weighted_amount' => $this->weightedMoney()->amount(),
            'expected_close_date' => $this->expected_close_date?->toDateString(),
            'notes' => $this->notes,
            'closed_at' => $this->closed_at?->toIso8601String(),
            'lost_reason' => $this->lost_reason,
            'owner_user_id' => $this->owner_user_id,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
