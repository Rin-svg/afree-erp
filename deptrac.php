<?php

declare(strict_types=1);

use Deptrac\Deptrac\Contract\Config\Collector\ClassLikeConfig;
use Deptrac\Deptrac\Contract\Config\DeptracConfig;
use Deptrac\Deptrac\Contract\Config\Layer;
use Deptrac\Deptrac\Contract\Config\Ruleset;

return static function (DeptracConfig $config): void {
    $baseContracts = Layer::withName('BaseContracts')->collectors(
        ClassLikeConfig::create('^Afree\\\\Base\\\\Contracts\\\\'),
    );
    $baseInternal = Layer::withName('BaseInternal')->collectors(
        ClassLikeConfig::create('^Afree\\\\Base\\\\(?!Contracts\\\\)'),
    );
    $demoContracts = Layer::withName('DemoContracts')->collectors(
        ClassLikeConfig::create('^Afree\\\\Demo\\\\Contracts\\\\'),
    );
    $demoInternal = Layer::withName('DemoInternal')->collectors(
        ClassLikeConfig::create('^Afree\\\\Demo\\\\(?!Contracts\\\\)'),
    );
    $partnersContracts = Layer::withName('PartnersContracts')->collectors(
        ClassLikeConfig::create('^Afree\\\\Partners\\\\Contracts\\\\'),
    );
    $partnersInternal = Layer::withName('PartnersInternal')->collectors(
        ClassLikeConfig::create('^Afree\\\\Partners\\\\(?!Contracts\\\\)'),
    );

    $config
        ->paths('./app', './packages/afree-base/src', './modules/afree_demo/src', './modules/afree_partners/src')
        ->cacheFile('./storage/framework/cache/deptrac.cache')
        ->layers($baseContracts, $baseInternal, $demoContracts, $demoInternal, $partnersContracts, $partnersInternal)
        ->rulesets(
            Ruleset::forLayer($baseContracts)->accesses($baseContracts),
            Ruleset::forLayer($baseInternal)->accesses($baseInternal, $baseContracts),
            Ruleset::forLayer($demoContracts)->accesses($demoContracts, $baseContracts),
            Ruleset::forLayer($demoInternal)->accesses($demoInternal, $demoContracts, $baseContracts),
            Ruleset::forLayer($partnersContracts)->accesses($partnersContracts, $baseContracts),
            Ruleset::forLayer($partnersInternal)->accesses($partnersInternal, $partnersContracts, $baseContracts),
        );
};
