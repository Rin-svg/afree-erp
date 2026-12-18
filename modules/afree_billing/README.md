# afree_billing

Module **Achats et facturation** d'Afree-ERP : commandes fournisseurs, approbations, réceptions, factures clients et fournisseurs, validation des factures et paiements liés.

Dépendances requises : `afree_base`, `afree_partners`, `afree_catalog` et `afree_sales`. Les partenaires, produits et commandes client sont lus par leurs contrats publics (`PartnerDirectory`, `ProductQuery`, `SalesOrderDirectory`) ; aucune table ni aucun modèle d'un autre module n'est lu directement. La navigation partagée affiche les modules activés autorisés pour l'utilisateur.

## Ce que le module contient

| Élément | Où le trouver | État |
|---|---|---|
| Manifeste : permissions, section de menu, événements publiés, contrat public | `module.json` | fait |
| Tables des commandes, réceptions, sources de facture, factures, lignes de facture et paiements, préfixées `afreebilling_` et réversibles | `migrations/` | fait |
| Domaine : statuts et transitions, exceptions métier | `src/Domain/` | fait |
| Cas d'usage (une transaction par cas d'usage, outbox et audit dans la même transaction) | `src/Application/` | fait |
| API REST et contrat OpenAPI | `src/Http/`, `routes/api.php`, `docs/openapi.yaml` | fait |
| Écrans web (commandes, réceptions, factures, validation et paiements) | `src/Http/Web/`, `routes/web.php`, `resources/views/`, `public/css/billing.css` | fait |
| Contrats publics et événements versionnés | `src/Contracts/` | fait |
| Traductions françaises et anglaises | `resources/lang/{fr,en}/ui.php` | fait |
| Tests | `../../tests/Feature/BillingInvoiceWorkflowTest.php` | en place |

## Règles métier

**Cycle de vie.** Une commande naît `draft` avec un numéro sans trou (`BC-AAAA-00001`, `DocumentNumberer`). Elle est modifiable tant qu'elle est en brouillon (en-tête et lignes). `submitted` la verrouille en attente d'approbation ; `approved` ouvre la réception ; `rejected` exige un motif et ferme la commande ; `received` est atteint quand toutes les lignes sont entièrement reçues ; `closed` clôture une commande réceptionnée ; `cancelled` annule une commande en brouillon, soumise ou approuvée sans aucune marchandise reçue. La clôture ne supprime pas les quantités réceptionnées : une facture peut aussi être créée pour une commande déjà clôturée. Une commande terminée (`rejected`, `closed`, `cancelled`) est en lecture seule.

**Fournisseur et produits.** Le fournisseur doit exister dans Partenaires, y être actif et avoir le rôle fournisseur. Chaque ligne référence un produit actif du Catalogue et conserve un instantané de sa référence, de son nom et de son unité. Sans prix unitaire, le prix de revient du produit s'applique.

**Montants et quantités.** Montants en `numeric(14,2)` et `Money`, quantités en `numeric(14,3)` (chaînes décimales, jamais de flottants). Le total de la commande est la somme des totaux de lignes (`quantité × prix unitaire`, arrondi au centime). Une quantité est strictement positive ; un montant n'est jamais négatif. Sans devise, le paramètre de module `default_currency` s'applique (`XAF` sinon).

**Réceptions.** Un bon de réception (`BR-AAAA-00001`) porte sur une ou plusieurs lignes d'une commande approuvée. La quantité reçue ne peut pas dépasser le reste à recevoir ; une ligne reçue partiellement garde la commande `approved`, et la commande passe `received` quand tout est reçu. Une commande partiellement reçue ne peut plus être annulée.

**Factures et paiements.** Une facture client est créée à partir d'une commande validée, en utilisant les quantités livrées par défaut (ou les quantités commandées, sélectionnées lors de la création). Une facture fournisseur peut être créée dès qu'une commande approuvée a reçu des quantités et reprend les quantités réceptionnées. Plusieurs factures peuvent être créées au fil des livraisons/réceptions ; le système déduit automatiquement les quantités déjà facturées et bloque une facture sans quantité nouvelle. Les montants, taxes et lignes sont figés au moment de la création. Une facture suit `draft → validated → paid` ; la validation publie l'événement de facture et seuls les paiements d'une facture validée sont acceptés. Chaque paiement est un enregistrement distinct lié à sa facture ; plusieurs paiements sont possibles, mais aucun ne peut dépasser le solde. Le statut devient `paid` lorsque le solde atteint zéro.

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

L'API REST actuelle couvre les commandes fournisseurs et leurs réceptions. La création, la validation et le paiement des factures sont disponibles dans l'interface web ci-dessous. Les erreurs API suivent RFC 9457 : 404 pour un enregistrement absent de l'organisation courante, 409 pour un statut incompatible et 422 pour une règle métier non respectée.

## Interface web

Les écrans vivent sous `/billing` et réutilisent le layout partagé et la feuille de style du module.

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
| `GET /invoices`, `GET /invoices/create`, `POST /invoices` | `billing.invoice.read` / `billing.invoice.create` | liste et création d'une facture client ou fournisseur |
| `GET /invoices/{invoice}` | `billing.invoice.read` | fiche de facture, lignes, paiements et solde |
| `POST /invoices/{invoice}/validate` | `billing.invoice.validate` | valider une facture |
| `POST /invoices/{invoice}/payments` | `billing.payment.create` | enregistrer un paiement total ou partiel |

Les textes affichés sont dans `resources/lang/fr` et `resources/lang/en` (clés `billing::ui.*`) ; les deux langues gardent exactement les mêmes clés.

**Limite connue.** Comme pour le CRM, `PartnerDirectory` ne propose que `exists` et `lookup`, et `ProductQuery` ne fournit pas de liste complète : les formulaires demandent l'identifiant du fournisseur (`…/partners/<identifiant>`) et du produit. Une recherche ajoutée aux contrats permettra une liste déroulante.

## Données

| Table | Contenu |
|---|---|
| `afreebilling_order` | commandes d'achat ; `supplier_id` référence un fournisseur de Partenaires (UUID vérifié par contrat, sans clé étrangère) |
| `afreebilling_order_line` | lignes ; `order_id` (clé étrangère interne), `product_id` (UUID vérifié par `ProductQuery`), instantané `sku`, `name`, `unit_id`, `unit_price`, `quantity`, `received_quantity`, `line_total` |
| `afreebilling_receipt` | bons de réception ; `order_id` (clé étrangère interne) |
| `afreebilling_receipt_line` | quantités reçues par ligne de commande ; clés étrangères internes |
| `afreebilling_invoice` | facture client ou fournisseur liée par UUID à sa commande source |
| `afreebilling_invoice_source` | verrou organisationnel sérialisant la facturation incrémentale d'une commande |
| `afreebilling_invoice_line` | instantané des quantités, prix unitaires, taxes et totaux facturés |
| `afreebilling_payment` | paiements liés à leur facture, avec numéro, mode, date et référence |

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
| `billing.invoice_generated.v1` | `invoice_id`, `invoice_number`, `customer_id`, `customer_name`, `issued_on`, `due_on`, `total_incl_tax`, `currency` |
| `billing.payment_received.v1` | `payment_id`, `invoice_id`, `customer_id`, `amount`, `currency`, `received_on` |
| `billing.supplier_invoice_validated.v1` | `invoice_id`, `invoice_number`, `supplier_id`, `supplier_name`, dates, total et devise |
| `billing.supplier_payment_made.v1` | `payment_id`, `invoice_id`, `supplier_id`, `amount`, devise et date |

## Activation

```bash
docker compose exec app php artisan afree:modules:activate afree_catalog
docker compose exec app php artisan afree:modules:activate afree_partners
docker compose exec app php artisan afree:modules:activate afree_sales
docker compose exec app php artisan afree:modules:activate afree_billing
```

Attribuez ensuite les permissions `billing.*` aux rôles concernés ; le module apparaît dans le tableau de bord sous `/billing`.

## Tests

```bash
php artisan test --filter=Billing
```

`ModuleApiContractTest` vérifie que les routes API correspondent à `docs/openapi.yaml`. Les commandes et réceptions sont disponibles par API et interface web ; les factures et paiements sont gérés dans l'interface web et leurs événements sont publiés dans l'outbox. Les commandes client sont consultées via le contrat public `SalesOrderDirectory`.
