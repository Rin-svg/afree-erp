# afree_purchase

Module **Achats** d'Afree-ERP : commandes fournisseurs, approbations et réceptions (totales ou partielles). Il couvre le cycle `brouillon → soumise → approuvée ou refusée → réceptionnée → clôturée`, ainsi que l'annulation.

Dépendances requises : `afree_base`, `afree_partners` et `afree_catalog`. Le fournisseur est lu par le contrat public `PartnerDirectory` de Partenaires et les produits par le contrat public `ProductQuery` du Catalogue : aucune table, aucun modèle et aucune clé étrangère d'un autre module ne sont utilisés (contrôlé par Deptrac). Les produits du Catalogue arrivent dans une autre PR : le module consomme le contrat et les faux `Afree\Catalog\Contracts\Testing\CatalogFakes`, sans modifier le Catalogue.

## Ce que le module contient

| Élément | Où le trouver | État |
|---|---|---|
| Manifeste : permissions, section de menu, événements publiés, contrat public | `module.json` | fait |
| Tables des commandes, lignes, réceptions et lignes de réception, préfixées `afreepurchase_` et réversibles | `migrations/` | fait |
| Domaine : statuts et transitions, exceptions métier | `src/Domain/` | fait |
| Cas d'usage (une transaction par cas d'usage, outbox et audit dans la même transaction) | `src/Application/` | fait |
| API REST et contrat OpenAPI | `src/Http/`, `routes/api.php`, `docs/openapi.yaml` | fait |
| Écrans web (commandes, lignes, approbation, réception) | `src/Http/Web/`, `routes/web.php`, `resources/views/`, `public/css/purchase.css` | fait |
| Contrat public et événements versionnés | `src/Contracts/` | fait |
| Traductions françaises et anglaises | `resources/lang/{fr,en}/ui.php` | fait |
| Tests | `tests/Feature/Purchase*Test.php` | fait |

## Règles métier

**Cycle de vie.** Une commande naît `draft` avec un numéro sans trou (`BC-AAAA-00001`, `DocumentNumberer`). Elle est modifiable tant qu'elle est en brouillon (en-tête et lignes). `submitted` la verrouille en attente d'approbation ; `approved` ouvre la réception ; `rejected` exige un motif et ferme la commande ; `received` est atteint quand toutes les lignes sont entièrement reçues ; `closed` clôture une commande réceptionnée ; `cancelled` annule une commande en brouillon, soumise ou approuvée sans aucune marchandise reçue. Une commande terminée (`rejected`, `closed`, `cancelled`) est en lecture seule.

**Fournisseur et produits.** Le fournisseur doit exister dans Partenaires, y être actif et avoir le rôle fournisseur. Chaque ligne référence un produit actif du Catalogue et conserve un instantané de sa référence, de son nom et de son unité. Sans prix unitaire, le prix de revient du produit s'applique.

**Montants et quantités.** Montants en `numeric(14,2)` et `Money`, quantités en `numeric(14,3)` (chaînes décimales, jamais de flottants). Le total de la commande est la somme des totaux de lignes (`quantité × prix unitaire`, arrondi au centime). Une quantité est strictement positive ; un montant n'est jamais négatif. Sans devise, le paramètre de module `default_currency` s'applique (`XAF` sinon).

**Réceptions.** Un bon de réception (`BR-AAAA-00001`) porte sur une ou plusieurs lignes d'une commande approuvée. La quantité reçue ne peut pas dépasser le reste à recevoir ; une ligne reçue partiellement garde la commande `approved`, et la commande passe `received` quand tout est reçu. Une commande partiellement reçue ne peut plus être annulée.

## API

Toutes les routes vivent sous `/api/v1/purchase`. Elles demandent un jeton Sanctum, sauf `/health`. Le contrat complet est dans [`docs/openapi.yaml`](docs/openapi.yaml), vérifié par les tests.

| Méthode et chemin | Permission | Rôle |
|---|---|---|
| `GET /purchase-orders`, `GET /purchase-orders/{order}` | `purchase.order.read` | lister (filtres `status`, `supplier_id`, `q`, `per_page`), consulter avec lignes et réceptions |
| `POST /purchase-orders` | `purchase.order.create` | créer un brouillon (lignes facultatives) |
| `PATCH /purchase-orders/{order}` | `purchase.order.update` | modifier le brouillon (409 sinon) |
| `POST /purchase-orders/{order}/lines`, `PATCH …/lines/{line}`, `DELETE …/lines/{line}` | `purchase.order.update` | gérer les lignes du brouillon |
| `POST /purchase-orders/{order}/submit` | `purchase.order.submit` | soumettre (au moins une ligne) |
| `POST /purchase-orders/{order}/approve`, `…/reject` | `purchase.order.approve` | approuver, refuser (motif obligatoire) |
| `POST /purchase-orders/{order}/cancel`, `…/close` | `purchase.order.cancel` | annuler, clôturer |
| `GET /purchase-orders/{order}/receipts`, `GET /receipts/{receipt}` | `purchase.receipt.read` | lister ou consulter les bons de réception |
| `POST /purchase-orders/{order}/receipts` | `purchase.receipt.create` | enregistrer une réception totale ou partielle |

Erreurs : 404 pour un enregistrement absent de l'organisation courante, 409 pour un statut incompatible, 422 pour une règle métier non respectée, toutes au format RFC 9457.

## Interface web

Les écrans vivent sous `/purchase` et réutilisent le layout partagé, les mêmes cas d'usage que l'API et la feuille de style du module.

| Méthode et chemin | Permission | Écran |
|---|---|---|
| `GET /` | `purchase.order.read` | liste filtrable (`q`, `status`) des commandes |
| `GET /orders/create`, `POST /orders` | `purchase.order.create` | création d'un brouillon |
| `GET /orders/{order}` | `purchase.order.read` | fiche : informations, lignes, réceptions, actions de workflow |
| `GET /orders/{order}/edit`, `PATCH /orders/{order}` | `purchase.order.update` | modification du brouillon |
| `POST /orders/{order}/lines`, `PATCH …/lines/{line}`, `DELETE …/lines/{line}` | `purchase.order.update` | lignes du brouillon |
| `POST /orders/{order}/submit` | `purchase.order.submit` | soumission |
| `POST /orders/{order}/approve`, `…/reject` | `purchase.order.approve` | approbation, refus avec motif |
| `POST /orders/{order}/cancel`, `…/close` | `purchase.order.cancel` | annulation, clôture |
| `POST /orders/{order}/receipts` | `purchase.receipt.create` | réception totale ou partielle |

Les textes affichés sont dans `resources/lang/fr` et `resources/lang/en` (clés `purchase::ui.*`) ; les deux langues gardent exactement les mêmes clés.

**Limite connue.** Comme pour le CRM, `PartnerDirectory` ne propose que `exists` et `lookup`, et `ProductQuery` ne fournit pas de liste complète : les formulaires demandent l'identifiant du fournisseur (`…/partners/<identifiant>`) et du produit. Une recherche ajoutée aux contrats permettra une liste déroulante.

## Données

| Table | Contenu |
|---|---|
| `afreepurchase_order` | commandes d'achat ; `supplier_id` référence un fournisseur de Partenaires (UUID vérifié par contrat, sans clé étrangère) |
| `afreepurchase_order_line` | lignes ; `order_id` (clé étrangère interne), `product_id` (UUID vérifié par `ProductQuery`), instantané `sku`, `name`, `unit_id`, `unit_price`, `quantity`, `received_quantity`, `line_total` |
| `afreepurchase_receipt` | bons de réception ; `order_id` (clé étrangère interne) |
| `afreepurchase_receipt_line` | quantités reçues par ligne de commande ; clés étrangères internes |

Chaque table porte `organization_id` et l'isolation par organisation est automatique (`BelongsToOrganization`).

## Contrat public et événements

`Afree\Purchase\Contracts\PurchaseOrderDirectory` (`exists`, `lookup`) donne aux autres modules une vue en lecture seule d'une commande (`PurchaseOrderSummary` avec son total en `Money`), sans exposer le modèle.

Événements écrits dans l'outbox dans la transaction de la donnée :

| Événement | Charge utile |
|---|---|
| `purchase.order_created.v1` | `order_id`, `number`, `supplier_id`, `total`, `currency` |
| `purchase.order_submitted.v1` | `order_id`, `number`, `supplier_id`, `total`, `currency` |
| `purchase.order_approved.v1` | `order_id`, `number`, `supplier_id`, `total`, `currency` |
| `purchase.order_rejected.v1` | `order_id`, `number`, `reason` |
| `purchase.order_cancelled.v1` | `order_id`, `number`, `reason` |
| `purchase.order_received.v1` | `order_id`, `number`, `receipt_id`, `receipt_number`, `status` |
| `purchase.order_closed.v1` | `order_id`, `number` |

## Activation

```bash
docker compose exec app php artisan afree:modules:activate afree_catalog
docker compose exec app php artisan afree:modules:activate afree_partners
docker compose exec app php artisan afree:modules:activate afree_purchase
```

Attribuez ensuite les permissions `purchase.*` aux rôles concernés ; le module apparaît dans le tableau de bord sous `/purchase`.

## Tests

```bash
php artisan test --filter=Purchase
```

`PurchaseOrderApiTest`, `PurchaseReceiptApiTest`, `PurchaseContractEventsTest` et `PurchaseWebInterfaceTest` couvrent les règles métier, les permissions, l'isolation par organisation, les événements (`EventPublisherFake`), le contrat public et les écrans web. `ModuleApiContractTest` vérifie que les routes correspondent à `docs/openapi.yaml`. Les produits viennent des faux du Catalogue (`CatalogFakes`) branchés dans le conteneur des tests.
