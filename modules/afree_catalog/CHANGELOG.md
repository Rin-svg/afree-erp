# Changelog

Toutes les évolutions notables du module `afree_catalog` sont consignées ici.

## [Non publié]

### Ajouté (0.1.1)
- Domaine du catalogue : produits (stockables, consommables, services), variantes et caractéristiques, catégories hiérarchiques, unités, taux de TVA, listes de prix avec paliers et promotions programmées.
- Implémentations réelles de `ProductQuery`, `PriceResolver`, `TaxRateQuery` et `UnitQuery`.
- Publication des événements produit dans l'outbox, dans la transaction de chaque cas d'usage.
- API REST de 25 routes et contrat `docs/openapi.yaml`.
- Écrans web : liste et kanban, fiche produit, formulaire, comparateur, import CSV, catégories, tarifs et promotions, unités et TVA.
- `ResolvedPrice::promotionId` (ajout en fin de constructeur, compatible).

### Modifié
- La page provisoire `/modules/catalog` du socle est remplacée par l'interface du module (`/catalog`).

### Ajouté
- Squelette du module et enregistrement comme paquet Composer local.
- Contrats publics : `ProductQuery`, `PriceResolver`, `TaxRateQuery`, `UnitQuery`, `ProductHistoryQuery`, `ProductPriceHistoryQuery`, leurs DTO et les exceptions `ProductNotFound` et `ProductNotSellable`.
- Faux en mémoire des contrats dans `src/Contracts/Testing` (`CatalogFakes`).
- Événements versionnés `catalog.product_created`, `catalog.product_updated`, `catalog.product_price_changed`, `catalog.product_archived` et `CatalogEventFactory`.
- Historique des produits : table `catalog_product_history`, listener idempotent `RecordProductHistory`.
- Tests de contrat des faux du catalogue (`PriceResolver`, `ProductQuery`, `TaxRateQuery`, `UnitQuery`, historique des produits) et tests unitaires de `CatalogEventFactory`.
- Traductions françaises et anglaises dans `resources/lang`.
- Section « Tests et qualité » et « Traductions » dans le README.
