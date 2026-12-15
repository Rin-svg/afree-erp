<?php

declare(strict_types=1);

namespace Afree\Reporting\Infrastructure;

use Illuminate\Database\Eloquent\Model;

/**
 * Rapport prédéfini (commun à toutes les organisations, créé par la migration 000007).
 *
 * @property string $code
 * @property string $name
 * @property string $description
 * @property string $source_module
 */
final class ReportDefinition extends Model
{
    public $incrementing = false;

    protected $table = 'reporting_report_definitions';

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    protected $fillable = ['code', 'name', 'description', 'source_module'];

    /** @return array<string, string> */
    public function toApiArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'source_module' => $this->source_module,
        ];
    }
}
