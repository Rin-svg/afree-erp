<?php

declare(strict_types=1);

namespace Afree\Base\Console;

use Afree\Base\Modules\ModuleManager;
use Illuminate\Console\Command;

final class ModulesUpdateCommand extends Command
{
    protected $signature = 'afree:modules:update {module : The module id to update}';

    protected $description = 'Run pending migrations for an installed module.';

    public function handle(ModuleManager $modules): int
    {
        $moduleId = (string) $this->argument('module');
        $modules->update($moduleId);

        $this->info("Module [{$moduleId}] is updated.");

        return self::SUCCESS;
    }
}
