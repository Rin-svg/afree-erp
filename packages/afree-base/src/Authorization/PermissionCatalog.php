<?php

declare(strict_types=1);

namespace Afree\Base\Authorization;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * The permissions known to the installation, as declared by module
 * manifests. A module's permissions are replaced as a whole on activation so
 * that removed permissions do not linger.
 */
final class PermissionCatalog
{
    public function __construct(
        private readonly ConnectionInterface $database,
    ) {}

    /**
     * @param  array<string, string>  $permissions  label indexed by code
     */
    public function sync(string $moduleId, array $permissions): void
    {
        $now = Carbon::now();
        $codes = array_keys($permissions);

        $this->database->table('base_permissions')
            ->where('module_id', $moduleId)
            ->whereNotIn('code', $codes)
            ->delete();

        foreach ($permissions as $code => $label) {
            $updated = $this->database->table('base_permissions')
                ->where('code', $code)
                ->where('module_id', $moduleId)
                ->update(['label' => $label, 'updated_at' => $now]);

            if ($updated === 0) {
                $this->database->table('base_permissions')->insert([
                    'code' => $code,
                    'module_id' => $moduleId,
                    'label' => $label,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function moduleOf(string $code): ?string
    {
        $moduleId = $this->database->table('base_permissions')->where('code', $code)->value('module_id');

        return is_string($moduleId) ? $moduleId : null;
    }
}
