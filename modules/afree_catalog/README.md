# afree_catalog

Module 3 d'Afree-ERP : catalogue des produits et services (produits stockables, consommables, services), prix, taxes, unités et historique des produits.

Seul `src/Contracts/` peut être importé par les autres modules.

## Contrats publics

| Interface | Rôle | Implémentation |
|---|---|---|
| `ProductQuery` | Lire un produit, vérifier une référence (`exists`), rechercher | `EloquentProductQuery` |
| `PriceResolver` | Prix unitaire HT applicable (liste client > liste générique > prix standard, puis promotion en cours) | `EloquentPriceResolver` |
| `TaxRateQuery` | Taux de TVA | `EloquentTaxRateQuery` |
| `UnitQuery` | Unités de mesure | `EloquentUnitQuery` |
| `ProductHistoryQuery` | Historique d'un produit | `EloquentProductHistoryQuery` |
| `ProductPriceHistoryQuery` | Évolution du prix, prix à une date | `EloquentProductPriceHistoryQuery` |

Dans leurs tests, les autres groupes peuvent utiliser les faux de `Afree\Catalog\Contracts\Testing` :

```php
use Afree\Catalog\Contracts\Testing\CatalogFakes;

$catalogFakes = CatalogFakes::withDemoData(); // RIZ-25 à 30,00 XAF HT, TVA 19,25 %
$catalogFakes->registerInContainer($this->app);
```

## Fonctionnalités

- **Produits** stockables, consommables et services : référence (SKU) unique, code-barres, prix de vente et coût d'achat, devise, archivage.
- **Variantes** : un produit peut être la variante d'un produit parent (taille, couleur, format), avec ses **caractéristiques** libres (`Origine: Cameroun`).
- **Catégories hiérarchiques** (Alimentation / Céréales), unités de mesure et taux de TVA. Le bouton « Installer les valeurs par défaut » crée les unités usuelles et la TVA du Cameroun (19,25 % et exonéré).
- **Listes de prix** génériques ou réservées à un client, avec paliers de quantité et dates de validité.
- **Promotions programmées** : remise en pourcentage sur un produit ou une catégorie, entre deux dates.
- **Comparateur** : 2 à 4 produits côte à côte (prix HT et TTC, marge, caractéristiques).
- **Import intelligent** d'un tableau Excel enregistré en CSV : chaque ligne est vérifiée, les doublons (dans le fichier ou déjà au catalogue) et les erreurs sont signalés ligne par ligne.
- **Historique** complet de chaque produit et évolution de son prix.

## API

25 routes sous `/api/v1/catalog`, décrites dans `docs/openapi.yaml` : produits, prix applicable, historique, comparaison, import, catégories, unités, TVA, listes de prix et promotions.

## Écrans web

`/catalog` : liste ou kanban des produits avec recherche et filtres, fiche produit (prix TTC, marge, historique), formulaire, import, comparaison, catégories, tarifs et promotions, unités et TVA.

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

## Tests et qualité

Les tests du module sont dans `tests/` :

| Dossier | Contenu |
|---|---|
| `tests/Contract` | Tests des contrats publics, via les faux de `Afree\Catalog\Contracts\Testing` |
| `tests/Unit` | Tests unitaires sans base de données (par exemple `CatalogEventFactory`) |
| `tests/Feature` | Tests de l'API avec base réelle (à venir) |
| `tests/Integration` | Tests avec les modules voisins (à venir) |

Lancer les tests du module, depuis la racine du dépôt :

    php vendor/bin/phpunit modules/afree_catalog/tests

Contrôles de qualité exigés avant chaque push (identiques à la CI) :

    php vendor/bin/pint --test modules/afree_catalog
    php vendor/bin/phpstan analyse modules/afree_catalog --memory-limit=1G --no-progress
    php vendor/bin/deptrac analyse --no-progress

Règles du module : `declare(strict_types=1)` partout, montants et taux en chaînes décimales (jamais de `float`), couverture d'au moins 80 % sur `Application` et `Domain`.

## Traductions

Les textes affichés sont dans `resources/lang/fr` et `resources/lang/en`. Les deux langues doivent avoir exactement les mêmes clés. Les clés s'utilisent sous la forme `catalog::messages.product.not_found`.
