# Changelog

Toutes les évolutions notables du module `afree_catalog` sont consignées ici.

## [Non publié]

### Ajouté
- Squelette du module et enregistrement comme paquet Composer local.
- Contrats publics : `ProductQuery`, `PriceResolver`, `TaxRateQuery`, `UnitQuery`, `ProductHistoryQuery`, `ProductPriceHistoryQuery`, leurs DTO et les exceptions `ProductNotFound` et `ProductNotSellable`.
- Faux en mémoire des contrats dans `src/Contracts/Testing` (`CatalogFakes`).
- Événements versionnés `catalog.product_created`, `catalog.product_updated`, `catalog.product_price_changed`, `catalog.product_archived` et `CatalogEventFactory`.
- Historique des produits : table `catalog_product_history`, listener idempotent `RecordProductHistory`.
- Tests de contrat des faux du catalogue (`PriceResolver`, `ProductQuery`, `TaxRateQuery`, `UnitQuery`, historique des produits) et tests unitaires de `CatalogEventFactory`.
- Traductions françaises et anglaises dans `resources/lang`.
- Section « Tests et qualité » et « Traductions » dans le README.
