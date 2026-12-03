<?php

declare(strict_types=1);

namespace Afree\Base\Console;

use Afree\Base\Modules\ModuleManager;
use Illuminate\Console\Command;

final class ModulesInstallCommand extends Command
{
    protected $signature = 'afree:modules:install {module : The module id to install}';

    protected $description = 'Install a module and its required dependencies without activating them.';

    public function handle(ModuleManager $modules): int
    {
        $moduleId = (string) $this->argument('module');
        $modules->install($moduleId);

        $this->info("Module [{$moduleId}] is installed.");

        return self::SUCCESS;
    }
}
