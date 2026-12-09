# afree_catalog

Module 3 d'Afree-ERP : catalogue des produits et services (produits stockables, consommables, services), prix, taxes, unités et historique des produits.

Seul `src/Contracts/` peut être importé par les autres modules.

## Contrats publics

| Interface | Rôle | Implémentation |
|---|---|---|
| `ProductQuery` | Lire un produit, vérifier une référence (`exists`), rechercher | à venir (domaine produits) |
| `PriceResolver` | Prix unitaire HT applicable (liste client > liste générique > prix standard) | à venir |
| `TaxRateQuery` | Taux de TVA | à venir |
| `UnitQuery` | Unités de mesure | à venir |
| `ProductHistoryQuery` | Historique d'un produit | `EloquentProductHistoryQuery` |
| `ProductPriceHistoryQuery` | Évolution du prix, prix à une date | `EloquentProductPriceHistoryQuery` |

En attendant les implémentations réelles, les autres groupes utilisent les faux de `Afree\Catalog\Contracts\Testing` :

```php
use Afree\Catalog\Contracts\Testing\CatalogFakes;

$catalogFakes = CatalogFakes::withDemoData(); // RIZ-25 à 30,00 XAF HT, TVA 19,25 %
$catalogFakes->registerInContainer($this->app);
```

## Événements publiés

| Clé | Contenu |
|---|---|
| `catalog.product_created.v1` | product_id, sku, name, type, unit_id, tax_rate_id, sale_price, currency, actor_id |
| `catalog.product_updated.v1` | product_id, sku, field_changes[], actor_id |
| `catalog.product_price_changed.v1` | product_id, sku, old_sale_price, new_sale_price, currency, actor_id |
| `catalog.product_archived.v1` | product_id, sku, type, actor_id |

`CatalogEventFactory` construit ces événements à partir du produit avant et après l'opération. Les cas d'usage les publient avec `EventPublisher::publish()` dans leur transaction (outbox du socle).

## Historique des produits

Le listener `RecordProductHistory` s'abonne aux 4 événements et écrit dans `catalog_product_history` (insertion seule). Il est idempotent grâce à `Idempotency::once()`, et chaque ligne est isolée par organisation.

Plus de détails : `docs/contracts-and-events.md`.
