<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

final class DatabaseModuleRegistry implements ModuleRegistry
{
    public function __construct(
        private readonly ConnectionInterface $database,
    ) {}

    public function state(string $moduleId): ?ModuleState
    {
        $state = $this->database
            ->table('base_modules')
            ->where('id', $moduleId)
            ->value('state');

        return $state === null ? null : ModuleState::from($state);
    }

    public function activeModuleIds(): array
    {
        return $this->database
            ->table('base_modules')
            ->where('state', ModuleState::Active->value)
            ->orderBy('id')
            ->pluck('id')
            ->all();
    }

    public function recordDiscovered(ModuleManifest $manifest): void
    {
        $now = Carbon::now();
        $existing = $this->database->table('base_modules')->where('id', $manifest->id)->exists();

        if ($existing) {
            $this->database->table('base_modules')
                ->where('id', $manifest->id)
                ->update([
                    'version' => $manifest->version,
                    'manifest' => json_encode($manifest, JSON_THROW_ON_ERROR),
                    'updated_at' => $now,
                ]);

            return;
        }

        $this->database->table('base_modules')->insert([
            'id' => $manifest->id,
            'version' => $manifest->version,
            'state' => ModuleState::Discovered->value,
            'manifest' => json_encode($manifest, JSON_THROW_ON_ERROR),
            'installed_at' => null,
            'activated_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function markInstalled(ModuleManifest $manifest): void
    {
        $this->setState($manifest, ModuleState::Installed, 'installed', [
            'installed_at' => Carbon::now(),
            'activated_at' => null,
        ]);
    }

    public function markUpdated(ModuleManifest $manifest): void
    {
        $now = Carbon::now();
        $this->database->table('base_modules')
            ->where('id', $manifest->id)
            ->update([
                'version' => $manifest->version,
                'manifest' => json_encode($manifest, JSON_THROW_ON_ERROR),
                'updated_at' => $now,
            ]);

        $this->database->table('base_module_history')->insert([
            'module_id' => $manifest->id,
            'action' => 'updated',
            'version' => $manifest->version,
            'context' => json_encode([], JSON_THROW_ON_ERROR),
            'created_at' => $now,
        ]);
    }

    public function markActive(ModuleManifest $manifest): void
    {
        $this->setState($manifest, ModuleState::Active, 'activated', [
            'activated_at' => Carbon::now(),
        ]);
    }

    public function markDisabled(ModuleManifest $manifest): void
    {
        $this->setState($manifest, ModuleState::Disabled, 'disabled', [
            'activated_at' => null,
        ]);
    }

    public function markError(ModuleManifest $manifest, string $exceptionClass): void
    {
        $this->setState(
            $manifest,
            ModuleState::Error,
            'installation_failed',
            ['activated_at' => null],
            ['phase' => 'installation', 'exception' => $exceptionClass],
        );
    }

    /**
     * @param  array<string, mixed>  $timestamps
     * @param  array<string, string>  $context
     */
    private function setState(
        ModuleManifest $manifest,
        ModuleState $state,
        string $action,
        array $timestamps,
        array $context = [],
    ): void {
        $now = Carbon::now();
        $this->database->table('base_modules')
            ->where('id', $manifest->id)
            ->update([
                'version' => $manifest->version,
                'state' => $state->value,
                'manifest' => json_encode($manifest, JSON_THROW_ON_ERROR),
                'updated_at' => $now,
                ...$timestamps,
            ]);

        $this->database->table('base_module_history')->insert([
            'module_id' => $manifest->id,
            'action' => $action,
            'version' => $manifest->version,
            'context' => json_encode($context, JSON_THROW_ON_ERROR),
            'created_at' => $now,
        ]);
    }
}
