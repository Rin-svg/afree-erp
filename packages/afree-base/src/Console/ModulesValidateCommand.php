<?php

declare(strict_types=1);

namespace Afree\Base\Console;

use Afree\Base\Modules\ModuleManager;
use Illuminate\Console\Command;

final class ModulesValidateCommand extends Command
{
    protected $signature = 'afree:modules:validate';

    protected $description = 'Validate module manifests, versions, prefixes, and dependencies.';

    public function handle(ModuleManager $modules): int
    {
        $ordered = $modules->validate();

        foreach ($ordered as $position => $module) {
            $this->line(($position + 1).". {$module->manifest->id}");
        }

        $this->info(count($ordered).' module(s) valid; dependency graph is acyclic.');

        return self::SUCCESS;
    }
}
