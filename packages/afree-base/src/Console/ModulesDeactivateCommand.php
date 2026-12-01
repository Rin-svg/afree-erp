<?php

declare(strict_types=1);

namespace Afree\Base\Console;

use Afree\Base\Modules\ModuleManager;
use Illuminate\Console\Command;

final class ModulesDeactivateCommand extends Command
{
    protected $signature = 'afree:modules:deactivate {module : The module id to deactivate}';

    protected $description = 'Deactivate a module without deleting its data.';

    public function handle(ModuleManager $modules): int
    {
        $moduleId = (string) $this->argument('module');
        $modules->deactivate($moduleId);

        $this->info("Module [{$moduleId}] is disabled; its data has been retained.");

        return self::SUCCESS;
    }
}
