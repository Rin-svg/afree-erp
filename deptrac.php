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
    $crmContracts = Layer::withName('CrmContracts')->collectors(
        ClassLikeConfig::create('^Afree\\\\Crm\\\\Contracts\\\\'),
    );
    $crmInternal = Layer::withName('CrmInternal')->collectors(
        ClassLikeConfig::create('^Afree\\\\Crm\\\\(?!Contracts\\\\)'),
    );
    $catalogContracts = Layer::withName('CatalogContracts')->collectors(
        ClassLikeConfig::create('^Afree\\\\Catalog\\\\Contracts\\\\'),
    );
    $catalogInternal = Layer::withName('CatalogInternal')->collectors(
        ClassLikeConfig::create('^Afree\\\\Catalog\\\\(?!Contracts\\\\)'),
    );
    $purchaseContracts = Layer::withName('PurchaseContracts')->collectors(
        ClassLikeConfig::create('^Afree\\\\Purchase\\\\Contracts\\\\'),
    );
    $purchaseInternal = Layer::withName('PurchaseInternal')->collectors(
        ClassLikeConfig::create('^Afree\\\\Purchase\\\\(?!Contracts\\\\)'),
    );

    $config
        ->paths('./app', './packages/afree-base/src', './modules/afree_demo/src', './modules/afree_partners/src', './modules/afree_crm/src', './modules/afree_catalog/src', './modules/afree_purchase/src')
        ->cacheFile('./storage/framework/cache/deptrac.cache')
        ->layers($baseContracts, $baseInternal, $demoContracts, $demoInternal, $partnersContracts, $partnersInternal, $crmContracts, $crmInternal, $catalogContracts, $catalogInternal, $purchaseContracts, $purchaseInternal)
        ->rulesets(
            Ruleset::forLayer($baseContracts)->accesses($baseContracts),
            Ruleset::forLayer($baseInternal)->accesses($baseInternal, $baseContracts),
            Ruleset::forLayer($demoContracts)->accesses($demoContracts, $baseContracts),
            Ruleset::forLayer($demoInternal)->accesses($demoInternal, $demoContracts, $baseContracts),
            Ruleset::forLayer($partnersContracts)->accesses($partnersContracts, $baseContracts),
            Ruleset::forLayer($partnersInternal)->accesses($partnersInternal, $partnersContracts, $baseContracts),
            // The CRM reaches afree_partners only through its public contract.
            Ruleset::forLayer($crmContracts)->accesses($crmContracts, $baseContracts),
            Ruleset::forLayer($crmInternal)->accesses($crmInternal, $crmContracts, $partnersContracts, $baseContracts),
            Ruleset::forLayer($catalogContracts)->accesses($catalogContracts, $baseContracts),
            Ruleset::forLayer($catalogInternal)->accesses($catalogInternal, $catalogContracts, $baseContracts),
            // The purchase module reaches afree_partners and afree_catalog only through their public contracts.
            Ruleset::forLayer($purchaseContracts)->accesses($purchaseContracts, $baseContracts),
            Ruleset::forLayer($purchaseInternal)->accesses($purchaseInternal, $purchaseContracts, $partnersContracts, $catalogContracts, $baseContracts),
        );
};
