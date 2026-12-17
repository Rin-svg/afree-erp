# afree_billing — Commandes fournisseurs

Module **Commandes fournisseurs** d'Afree-ERP : commandes d'achat, approbations et réceptions (totales ou partielles). Il couvre le cycle `brouillon → soumise → approuvée ou refusée → réceptionnée → clôturée`, ainsi que l'annulation. Dans le menu, il apparaît sous le nom **Commandes fournisseurs** (chemin `/billing`) pour le distinguer du module `afree_purchase` (menu **Achats**, `/purchase`).

Dépendances requises : `afree_base`, `afree_partners` et `afree_catalog`. Le fournisseur est lu par le contrat public `PartnerDirectory` de Partenaires (`lookup`, `searchSuppliers`) et les produits par le contrat public `ProductQuery` du Catalogue (`getById`, `search`) : aucune table, aucun modèle et aucune clé étrangère d'un autre module ne sont utilisés (contrôlé par Deptrac). `afree_inventory` est une dépendance facultative : quand il est actif, les réceptions alimentent le stock (voir **Réceptions**).

## Ce que le module contient

| Élément | Où le trouver | État |
|---|---|---|
| Manifeste : permissions, section de menu, événements publiés, contrat public | `module.json` | fait |
| Tables des commandes, lignes, réceptions et lignes de réception, préfixées `afreebilling_` et réversibles | `migrations/` | fait |
| Domaine : statuts et transitions, exceptions métier | `src/Domain/` | fait |
| Cas d'usage (une transaction par cas d'usage, outbox et audit dans la même transaction) | `src/Application/` | fait |
| API REST et contrat OpenAPI | `src/Http/`, `routes/api.php`, `docs/openapi.yaml` | fait |
| Écrans web (commandes, lignes, approbation, réception) | `src/Http/Web/`, `routes/web.php`, `resources/views/`, `public/css/billing.css` | fait |
| Contrat public et événements versionnés | `src/Contracts/` | fait |
| Traductions françaises et anglaises | `resources/lang/{fr,en}/ui.php` | fait |
| Tests | `tests/Feature/Billing*Test.php` | fait |

## Règles métier

**Cycle de vie.** Une commande naît `draft` avec un numéro sans trou (`BC-AAAA-00001`, `DocumentNumberer`). Elle est modifiable tant qu'elle est en brouillon (en-tête et lignes). `submitted` la verrouille en attente d'approbation ; `approved` ouvre la réception ; `rejected` exige un motif et ferme la commande ; `received` est atteint quand toutes les lignes sont entièrement reçues ; `closed` clôture une commande réceptionnée ; `cancelled` annule une commande en brouillon, soumise ou approuvée sans aucune marchandise reçue. Une commande terminée (`rejected`, `closed`, `cancelled`) est en lecture seule.

**Fournisseur et produits.** Le fournisseur doit exister dans Partenaires, y être actif et avoir le rôle fournisseur. Chaque ligne référence un produit actif du Catalogue et conserve un instantané de sa référence, de son nom et de son unité. Sans prix unitaire, le prix de revient du produit s'applique.

**Montants et quantités.** Montants en `numeric(14,2)` et `Money`, quantités en `numeric(14,3)` (chaînes décimales, jamais de flottants). Le total de la commande est la somme des totaux de lignes (`quantité × prix unitaire`, arrondi au centime). Une quantité est strictement positive ; un montant n'est jamais négatif. Sans devise, le paramètre de module `default_currency` s'applique (`XAF` sinon).

**Réceptions.** Un bon de réception (`BR-AAAA-00001`) porte sur une ou plusieurs lignes d'une commande approuvée. La quantité reçue ne peut pas dépasser le reste à recevoir ; une ligne reçue partiellement garde la commande `approved`, et la commande passe `received` quand tout est reçu. Une commande partiellement reçue ne peut plus être annulée.

**Stock (afree_inventory).** Si le module Stocks est actif, chaque réception entre en stock par le contrat public `StockReceiver::receive` (entrée `in`, source `billing_receipt`, identifiant du bon de réception), dans l'entrepôt par défaut de l'organisation lu par `WarehouseDirectory::defaultWarehouseId`. Seuls les produits stockables (`type = storable`) du Catalogue entrent en stock ; les services et les consommables sont ignorés. Sans entrepôt par défaut, la réception est enregistrée sans mouvement de stock. Le tout se passe dans la même transaction que la réception.

## API

Toutes les routes vivent sous `/api/v1/billing`. Elles demandent un jeton Sanctum, sauf `/health`. Le contrat complet est dans [`docs/openapi.yaml`](docs/openapi.yaml), vérifié par les tests.

| Méthode et chemin | Permission | Rôle |
|---|---|---|
| `GET /billing-orders`, `GET /billing-orders/{order}` | `billing.order.read` | lister (filtres `status`, `supplier_id`, `q`, `per_page`), consulter avec lignes et réceptions |
| `POST /billing-orders` | `billing.order.create` | créer un brouillon (lignes facultatives) |
| `PATCH /billing-orders/{order}` | `billing.order.update` | modifier le brouillon (409 sinon) |
| `POST /billing-orders/{order}/lines`, `PATCH …/lines/{line}`, `DELETE …/lines/{line}` | `billing.order.update` | gérer les lignes du brouillon |
| `POST /billing-orders/{order}/submit` | `billing.order.submit` | soumettre (au moins une ligne) |
| `POST /billing-orders/{order}/approve`, `…/reject` | `billing.order.approve` | approuver, refuser (motif obligatoire) |
| `POST /billing-orders/{order}/cancel`, `…/close` | `billing.order.cancel` | annuler, clôturer |
| `GET /billing-orders/{order}/receipts`, `GET /receipts/{receipt}` | `billing.receipt.read` | lister ou consulter les bons de réception |
| `POST /billing-orders/{order}/receipts` | `billing.receipt.create` | enregistrer une réception totale ou partielle |

Erreurs : 404 pour un enregistrement absent de l'organisation courante, 409 pour un statut incompatible, 422 pour une règle métier non respectée, toutes au format RFC 9457.

## Interface web

Les écrans vivent sous `/billing` et réutilisent le layout partagé, les mêmes cas d'usage que l'API et la feuille de style du module.

| Méthode et chemin | Permission | Écran |
|---|---|---|
| `GET /` | `billing.order.read` | liste filtrable (`q`, `status`) des commandes |
| `GET /orders/create`, `POST /orders` | `billing.order.create` | création d'un brouillon |
| `GET /orders/{order}` | `billing.order.read` | fiche : informations, lignes, réceptions, actions de workflow |
| `GET /orders/{order}/edit`, `PATCH /orders/{order}` | `billing.order.update` | modification du brouillon |
| `POST /orders/{order}/lines`, `PATCH …/lines/{line}`, `DELETE …/lines/{line}` | `billing.order.update` | lignes du brouillon |
| `POST /orders/{order}/submit` | `billing.order.submit` | soumission |
| `POST /orders/{order}/approve`, `…/reject` | `billing.order.approve` | approbation, refus avec motif |
| `POST /orders/{order}/cancel`, `…/close` | `billing.order.cancel` | annulation, clôture |
| `POST /orders/{order}/receipts` | `billing.receipt.create` | réception totale ou partielle |

Les textes affichés sont dans `resources/lang/fr` et `resources/lang/en` (clés `billing::ui.*`) ; les deux langues gardent exactement les mêmes clés.

**Sélection du fournisseur et des produits.** Le formulaire de commande propose une liste déroulante des fournisseurs actifs (`PartnerDirectory::searchSuppliers`, 100 au plus) et la fiche d'un brouillon propose une liste déroulante des produits actifs du Catalogue (`ProductQuery::search`, 100 au plus). Le fournisseur d'une commande existante reste proposé même s'il a été archivé depuis. L'API conserve les identifiants UUID (`supplier_id`, `product_id`).

## Données

| Table | Contenu |
|---|---|
| `afreebilling_order` | commandes d'achat ; `supplier_id` référence un fournisseur de Partenaires (UUID vérifié par contrat, sans clé étrangère) |
| `afreebilling_order_line` | lignes ; `order_id` (clé étrangère interne), `product_id` (UUID vérifié par `ProductQuery`), instantané `sku`, `name`, `unit_id`, `unit_price`, `quantity`, `received_quantity`, `line_total` |
| `afreebilling_receipt` | bons de réception ; `order_id` (clé étrangère interne) |
| `afreebilling_receipt_line` | quantités reçues par ligne de commande ; clés étrangères internes |

Chaque table porte `organization_id` et l'isolation par organisation est automatique (`BelongsToOrganization`).

## Contrat public et événements

`Afree\Billing\Contracts\BillingOrderDirectory` (`exists`, `lookup`) donne aux autres modules une vue en lecture seule d'une commande (`BillingOrderSummary` avec son total en `Money`), sans exposer le modèle.

Événements écrits dans l'outbox dans la transaction de la donnée :

| Événement | Charge utile |
|---|---|
| `billing.order_created.v1` | `order_id`, `number`, `supplier_id`, `total`, `currency` |
| `billing.order_submitted.v1` | `order_id`, `number`, `supplier_id`, `total`, `currency` |
| `billing.order_approved.v1` | `order_id`, `number`, `supplier_id`, `total`, `currency` |
| `billing.order_rejected.v1` | `order_id`, `number`, `reason` |
| `billing.order_cancelled.v1` | `order_id`, `number`, `reason` |
| `billing.order_received.v1` | `order_id`, `number`, `receipt_id`, `receipt_number`, `status` |
| `billing.order_closed.v1` | `order_id`, `number` |

## Activation

```bash
docker compose exec app php artisan afree:modules:activate afree_catalog
docker compose exec app php artisan afree:modules:activate afree_partners
docker compose exec app php artisan afree:modules:activate afree_billing
```

Attribuez ensuite les permissions `billing.*` aux rôles concernés ; le module apparaît dans le tableau de bord sous `/billing`.

## Tests

```bash
php artisan test --filter=Billing
```

`tests/Feature/BillingOrderApiTest.php` et `tests/Feature/BillingWebInterfaceTest.php` (avec `BillingTestHelpers.php`) couvrent les règles métier, les champs `PartnerDirectory` et `ProductQuery`, les permissions, l'isolation par organisation, les événements écrits dans l'outbox, le contrat public `BillingOrderDirectory` et les écrans web. `tests/Feature/BillingInventoryStockTest.php` couvre l'entrée en stock d'une réception avec le vrai `afree_inventory`. `ModuleApiContractTest` vérifie que les routes correspondent à `docs/openapi.yaml`. Les fournisseurs sont lus dans la vraie table de `afree_partners` ; les produits viennent des faux du Catalogue (`CatalogFakes`) branchés dans le conteneur des tests.
