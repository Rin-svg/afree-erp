# afree_sales

Module 7 d'Afree-ERP : **ventes**. Devis, commandes clients, demande de
réservation de stock et livraisons. Le module s'appuie uniquement sur les
contrats publics du socle, de `afree_partners` et de `afree_catalog` ; il
échange avec `afree_inventory` et `afree_reporting` par des événements
versionnés.

Le processus complet, avec un exemple concret chiffré, est décrit dans
[`docs/process.md`](docs/process.md).

## Ce que le module contient

| Élément | Où le trouver | État |
|---|---|---|
| Manifeste : permissions, menu, événements, contrat public | `module.json` | fait |
| Tables devis, commandes, lignes, livraisons (`afreesales_`) | `migrations/` | fait |
| Domaine : statuts, transitions, exceptions métier | `src/Domain/` | fait |
| Cas d'usage (une transaction par cas d'usage, outbox et audit dedans) | `src/Application/` | fait |
| API REST et contrat OpenAPI | `src/Http/`, `routes/api.php`, `docs/openapi.yaml` | fait |
| Aperçu web `/sales` | `routes/web.php`, `src/Http/Web/`, `resources/` | fait |
| Contrat public `SalesOrderDirectory` | `src/Contracts/` | fait |
| Écouteur des réponses de réservation de stock | `src/Listeners/` | fait |
| Tests | `tests/Feature/Sales*Test.php` | fait |

## Dépendances

- Obligatoires : `afree_base`, `afree_partners` (client), `afree_catalog`
  (produit, prix, TVA).
- Facultative : `afree_inventory` (réservation du stock par événements).

## Permissions

| Code | Rôle |
|---|---|
| `sales.quote.read` | consulter les devis |
| `sales.quote.create` | créer un devis |
| `sales.quote.update` | modifier un devis et ses lignes |
| `sales.quote.manage` | envoyer, accepter, refuser, annuler un devis |
| `sales.order.read` | consulter les commandes |
| `sales.order.create` | créer une commande, convertir un devis |
| `sales.order.update` | modifier une commande brouillon et ses lignes |
| `sales.order.confirm` | valider une commande |
| `sales.order.cancel` | annuler une commande |
| `sales.delivery.read` | consulter les livraisons |
| `sales.delivery.create` | enregistrer une livraison |

## Règles clés

- Le client doit être un partenaire actif avec le rôle client ; les produits
  doivent être actifs dans le catalogue. Aucune table d'un autre module n'est
  lue.
- Numérotation sans trou : `DEV-AAAA-00001` (devis), `CMD-AAAA-00001`
  (commandes), `BL-AAAA-00001` (bons de livraison).
- Montants en `numeric(14,2)` avec `Money`, quantités en `numeric(14,3)`,
  jamais de flottants.
- Un devis accepté ne se modifie plus et ne se convertit qu'une fois.
- La validation d'une commande exige un `warehouse_id` pour chaque ligne
  stockable ; elle publie `sales.order_validated.v1` puis
  `sales.stock_reservation_requested.v1`.
- Après validation, une ligne stockable attend `inventory.stock_reserved.v1` ou
  `inventory.stock_reservation_refused.v1` ; la commande suit avec
  `stock_status` (`pending`, `reserved`, `refused`).
- La livraison peut être partielle ; le cumul ne dépasse jamais la quantité
  commandée. La commande passe `partially_delivered` puis `delivered`.
- Une commande validée peut être annulée tant que rien n'a été livré ; elle
  publie alors `sales.order_cancelled.v1` et le stocks libère ses réservations.
- Chaque écriture métier, son événement d'outbox et son audit vivent dans la
  même transaction.

## API

Toutes les routes sont sous `/api/v1/sales`, protégées par un jeton Sanctum
et une permission, et décrites dans [`docs/openapi.yaml`](docs/openapi.yaml).

| Méthode et chemin | Permission |
|---|---|
| `GET /health` | public |
| `GET /quotes`, `GET /quotes/{quote}` | `sales.quote.read` |
| `POST /quotes` | `sales.quote.create` |
| `PATCH /quotes/{quote}`, `POST/PATCH/DELETE /quotes/{quote}/lines…` | `sales.quote.update` |
| `POST /quotes/{quote}/send|accept|reject|cancel` | `sales.quote.manage` |
| `POST /quotes/{quote}/convert` | `sales.order.create` |
| `GET /orders`, `GET /orders/{order}` | `sales.order.read` |
| `POST /orders` | `sales.order.create` |
| `PATCH /orders/{order}`, `POST/PATCH/DELETE /orders/{order}/lines…` | `sales.order.update` |
| `POST /orders/{order}/validate` | `sales.order.confirm` |
| `POST /orders/{order}/cancel` | `sales.order.cancel` |
| `POST /orders/{order}/deliveries` | `sales.delivery.create` |
| `GET /orders/{order}/deliveries`, `GET /deliveries/{delivery}` | `sales.delivery.read` |

Erreurs : `404` pour un enregistrement absent de l'organisation courante,
`409` pour un statut incompatible, `422` pour une règle métier non respectée,
toutes au format RFC 9457.

## Événements

Publiés : `sales.quote_created.v1`, `sales.quote_accepted.v1`,
`sales.quote_rejected.v1`, `sales.order_created.v1`,
`sales.order_validated.v1`, `sales.order_cancelled.v1`,
`sales.stock_reservation_requested.v1`, `sales.delivery_recorded.v1`.

Écoutés : `inventory.stock_reserved.v1`,
`inventory.stock_reservation_refused.v1` et `crm.opportunity_won.v1`.

Lien avec le CRM (dépendance facultative `afree_crm`) : quand une opportunité
est gagnée, l'écouteur idempotent `PrepareQuoteFromWonOpportunity` prépare un
devis brouillon pour son client, avec une note qui rappelle l'opportunité et
son montant estimé. Le devis garde `crm_opportunity_id` (lien vers
l'opportunité sur sa fiche) ; une opportunité ne donne jamais deux devis. Si
le client a été archivé entre-temps, aucun devis n'est créé. Seul l'événement
du CRM est utilisé : aucune classe ni table d'`afree_crm`.

## Interface web

Les écrans vivent sous `/sales` et réutilisent le layout partagé, les mêmes cas
que l’API et la feuille de style du module (`public/css/sales.css`) :

| Écran | Route | Permission |
|---|---|---|
| Vue d’ensemble | `GET /sales` | `sales.quote.read` |
| Devis : liste, création, fiche, lignes | `/sales/quotes…` | `sales.quote.read`, `sales.quote.create`, `sales.quote.update` |
| Devis : envoyer, accepter, refuser, annuler | `POST /sales/quotes/{id}/…` | `sales.quote.manage` |
| Devis : convertir en commande | `POST /sales/quotes/{id}/convert` | `sales.order.create` |
| Commandes : liste, création, fiche, lignes | `/sales/orders…` | `sales.order.read`, `sales.order.create`, `sales.order.update` |
| Commandes : valider, annuler, livrer | `POST /sales/orders/{id}/…` | `sales.order.confirm`, `sales.order.cancel`, `sales.delivery.create` |
| Livraisons : fiche | `GET /sales/deliveries/{id}` | `sales.delivery.read` |

## Contrat public

`Afree\Sales\Contracts\SalesOrderDirectory` (`exists`, `lookup`) donne aux
autres modules une vue en lecture seule d'une commande
(`SalesOrderSummary` avec numéro, client, statut et total `Money`), sans
exposer le modèle. La synthèse contient aussi le nom du client et les
instantanés des lignes (quantités commandées/livrées, prix et taxe) pour que
la facturation applique sa politique de quantité sans lire les tables de
Ventes.

## Activation

```bash
docker compose exec app php artisan afree:modules:activate afree_partners
docker compose exec app php artisan afree:modules:activate afree_catalog
docker compose exec app php artisan afree:modules:activate afree_sales
```

Attribuez ensuite les permissions `sales.*` aux rôles concernés ; le module
apparaît dans le tableau de bord sous `/sales`.

## Tests

```bash
php artisan test --filter=Sales
```

`SalesQuoteApiTest`, `SalesOrderApiTest`, `SalesDeliveryApiTest` et
`SalesContractEventsTest` couvrent les devis, les commandes, la validation,
les événements (outbox réelle ou faux du bus), les livraisons partielles et
totales, les annulations, les permissions, l'isolation par organisation et
l'écouteur des réponses de stock.
