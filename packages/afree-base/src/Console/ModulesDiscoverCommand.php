<?php

declare(strict_types=1);

namespace Afree\Base\Console;

use Afree\Base\Modules\ModuleManager;
use Illuminate\Console\Command;

final class ModulesDiscoverCommand extends Command
{
    protected $signature = 'afree:modules:discover';

    protected $description = 'Discover module manifests and update the module registry.';

    public function handle(ModuleManager $modules): int
    {
        $discovered = $modules->discover();

        foreach ($discovered as $module) {
            $this->line("{$module->manifest->id} ({$module->manifest->version})");
        }

        $this->info(count($discovered).' module(s) discovered.');

        return self::SUCCESS;
    }
}
