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
    $serviceContracts = Layer::withName('ServiceContracts')->collectors(
        ClassLikeConfig::create('^Afree\\\\Service\\\\Contracts\\\\'),
    );
    $serviceInternal = Layer::withName('ServiceInternal')->collectors(
        ClassLikeConfig::create('^Afree\\\\Service\\\\(?!Contracts\\\\)'),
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
    $billingContracts = Layer::withName('BillingContracts')->collectors(
        ClassLikeConfig::create('^Afree\\\\Billing\\\\Contracts\\\\'),
    );
    $billingInternal = Layer::withName('BillingInternal')->collectors(
        ClassLikeConfig::create('^Afree\\\\Billing\\\\(?!Contracts\\\\)'),
    );
    $orgContracts = Layer::withName('OrgContracts')->collectors(
        ClassLikeConfig::create('^Afree\\\\Org\\\\Contracts\\\\'),
    );
    $orgInternal = Layer::withName('OrgInternal')->collectors(
        ClassLikeConfig::create('^Afree\\\\Org\\\\(?!Contracts\\\\)'),
    );
    $salesContracts = Layer::withName('SalesContracts')->collectors(
        ClassLikeConfig::create('^Afree\\\\Sales\\\\Contracts\\\\'),
    );
    $salesInternal = Layer::withName('SalesInternal')->collectors(
        ClassLikeConfig::create('^Afree\\\\Sales\\\\(?!Contracts\\\\)'),
    );

    $config
        ->paths(
            './app',
            './packages/afree-base/src',
            './modules/afree_demo/src',
            './modules/afree_org/src',
            './modules/afree_partners/src',
            './modules/afree_service/src',
            './modules/afree_crm/src',
            './modules/afree_catalog/src',
            './modules/afree_billing/src',
            './modules/afree_sales/src',
        )
        ->cacheFile('./storage/framework/cache/deptrac.cache')
        ->layers($baseContracts, $baseInternal, $demoContracts, $demoInternal, $partnersContracts, $partnersInternal, $serviceContracts, $serviceInternal, $crmContracts, $crmInternal, $orgContracts, $orgInternal, $catalogContracts, $catalogInternal, $billingContracts, $billingInternal, $salesContracts, $salesInternal)
        ->rulesets(
            Ruleset::forLayer($baseContracts)->accesses($baseContracts),
            Ruleset::forLayer($baseInternal)->accesses($baseInternal, $baseContracts),
            Ruleset::forLayer($demoContracts)->accesses($demoContracts, $baseContracts),
            Ruleset::forLayer($demoInternal)->accesses($demoInternal, $demoContracts, $baseContracts),
            Ruleset::forLayer($partnersContracts)->accesses($partnersContracts, $baseContracts),
            Ruleset::forLayer($partnersInternal)->accesses($partnersInternal, $partnersContracts, $baseContracts),
            Ruleset::forLayer($serviceContracts)->accesses($serviceContracts, $baseContracts),
            Ruleset::forLayer($serviceInternal)->accesses($serviceInternal, $serviceContracts, $partnersContracts, $baseContracts),
            // The CRM reaches afree_partners only through its public contract.
            Ruleset::forLayer($crmContracts)->accesses($crmContracts, $baseContracts),
            Ruleset::forLayer($crmInternal)->accesses($crmInternal, $crmContracts, $partnersContracts, $baseContracts),
            Ruleset::forLayer($orgContracts)->accesses($orgContracts, $baseContracts),
            Ruleset::forLayer($orgInternal)->accesses($orgInternal, $orgContracts, $baseContracts),
            Ruleset::forLayer($catalogContracts)->accesses($catalogContracts, $baseContracts),
            Ruleset::forLayer($catalogInternal)->accesses($catalogInternal, $catalogContracts, $baseContracts),
            Ruleset::forLayer($billingContracts)->accesses($billingContracts, $baseContracts),
            Ruleset::forLayer($billingInternal)->accesses($billingInternal, $billingContracts, $partnersContracts, $catalogContracts, $salesContracts, $baseContracts),
            // Sales reaches partners and catalog only through their public contracts.
            Ruleset::forLayer($salesContracts)->accesses($salesContracts, $baseContracts),
            Ruleset::forLayer($salesInternal)->accesses($salesInternal, $salesContracts, $partnersContracts, $catalogContracts, $baseContracts),
        );
};
