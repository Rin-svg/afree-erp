<?php

declare(strict_types=1);

namespace Afree\Base\Console;

use Afree\Base\Modules\ModuleManager;
use Illuminate\Console\Command;

final class ModulesActivateCommand extends Command
{
    protected $signature = 'afree:modules:activate {module : The module id to activate}';

    protected $description = 'Install module migrations and activate a module.';

    public function handle(ModuleManager $modules): int
    {
        $moduleId = (string) $this->argument('module');
        $modules->activate($moduleId);

        $this->info("Module [{$moduleId}] is active.");

        return self::SUCCESS;
    }
}
