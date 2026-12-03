<?php

declare(strict_types=1);

namespace Afree\Base\Settings;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Settings\ModuleSettings;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use JsonException;

final class DatabaseModuleSettings implements ModuleSettings
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly OrganizationContext $organizations,
    ) {}

    public function get(string $moduleId, string $key, mixed $default = null): mixed
    {
        $this->validateKey($moduleId, $key);
        $value = $this->database->table('base_settings')
            ->where('organization_id', $this->organizations->require())
            ->where('module_id', $moduleId)
            ->where('key', $key)
            ->value('value');

        if ($value === null) {
            return $default;
        }

        if (! is_string($value)) {
            throw new JsonException("Stored setting [{$moduleId}.{$key}] is not a JSON string.");
        }

        return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    }

    public function set(string $moduleId, string $key, mixed $value): void
    {
        $this->validateKey($moduleId, $key);
        $now = Carbon::now();

        $this->database->table('base_settings')->upsert(
            [[
                'organization_id' => $this->organizations->require(),
                'module_id' => $moduleId,
                'key' => $key,
                'value' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['organization_id', 'module_id', 'key'],
            ['value', 'updated_at'],
        );
    }

    private function validateKey(string $moduleId, string $key): void
    {
        if (preg_match('/\Aafree_[a-z]+(?:_[a-z]+)*\z/', $moduleId) !== 1) {
            throw new InvalidArgumentException("Invalid module id [{$moduleId}].");
        }

        if (preg_match('/\A[a-z][a-z0-9._-]{0,99}\z/', $key) !== 1) {
            throw new InvalidArgumentException("Invalid setting key [{$key}].");
        }
    }
}
