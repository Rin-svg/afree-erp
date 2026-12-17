# Processus de gestion des ventes

Ce document décrit le fonctionnement du module `afree_sales` : la chaîne de
traitement d'une vente, les acteurs, les états d'un devis et d'une commande,
les événements échangés avec les autres modules, puis un exemple concret
chiffré.

## 1. Vue d'ensemble

```text
Client ──1. devis──▶ Commercial ──2. accepté──▶ Convertir en commande
                                                   │
                                   3. validation (sales)
                                     ├─ sales.order_validated.v1 ──▶ Reporting
                                     └─ sales.stock_reservation_requested.v1 ──▶ Stocks
                                                   │
                                   4. réservation (stocks)
                                     ├─ inventory.stock_reserved.v1 ──▶ Sales (stock_status=reserved)
                                     └─ inventory.stock_reservation_refused.v1 ──▶ Sales (stock_status=refused)
                                                   │
                                   5. livraison partielle ou totale ──▶ sales.delivery_recorded.v1
                                                   │
                                   6. annulation éventuelle ──▶ sales.order_cancelled.v1 (libère le stock)
                                                   │
                                   7. facturation (billing) ──▶ lit la commande via SalesOrderDirectory
```

Le module ne partage aucune transaction avec les autres modules (ADR 0005).
Il vérifie les clients par `Afree\Partners\Contracts\PartnerDirectory`, lit
les produits et les prix par `ProductQuery` et `PriceResolver` du catalogue,
et échange avec les stocks et le reporting par des événements versionnés.

## 2. Acteurs et permissions

| Acteur | Permissions typiques |
|---|---|
| Commercial | `sales.quote.read`, `sales.quote.create`, `sales.quote.update`, `sales.quote.manage`, `sales.order.read`, `sales.order.create`, `sales.order.update` |
| Responsable ventes | `sales.order.confirm`, `sales.order.cancel` |
| Magasinier / livreur | `sales.delivery.read`, `sales.delivery.create`, `sales.order.read` |
| Comptable | `sales.quote.read`, `sales.order.read`, `sales.delivery.read` |

Chaque permission est déclarée dans `module.json` et n'est effective que si le
module est actif.

## 3. Étape 1 — Créer un devis

- `POST /api/v1/sales/quotes` (ou `POST /quotes`) avec le client et,
  facultativement, les lignes.
- Le client doit être un partenaire `active` de l'organisation, avec le rôle
  client (`is_customer`).
- Chaque ligne contient un produit du catalogue, une quantité (3 décimales,
  strictement positive) et, facultativement, un prix unitaire HT.
- Sans prix imposé, `PriceResolver` choisit le prix : liste du client, puis
  liste générique, puis prix standard, promotions comprises.
- Le numéro `DEV-AAAA-00001` vient de la numérotation sans trou du socle.
- Les montants utilisent `Money` (jamais de flottants) :
  - HT ligne = prix unitaire × quantité, arrondi au centime ;
  - TVA ligne = HT ligne × taux de TVA / 100, arrondi au centime ;
  - TTC ligne = HT + TVA.
- Événement `sales.quote_created.v1` publié dans la même transaction, plus
  une entrée d'audit `sales.quote.created`.

**États d'un devis**

| État | Signification | Actions possibles |
|---|---|---|
| `draft` | modifiable | modifier, ajouter/supprimer des lignes, envoyer, annuler |
| `sent` | envoyé au client | accepter, refuser, annuler |
| `accepted` | accepté | convertir en commande |
| `rejected` | refusé | lecture seule |
| `cancelled` | annulé | lecture seule |

## 4. Étape 2 — Envoyer et décider

- `POST /quotes/{id}/send` : un devis brouillon sans ligne est refusé (422).
- `POST /quotes/{id}/accept` : passe `sent` → `accepted`, publie
  `sales.quote_accepted.v1`.
- `POST /quotes/{id}/reject` : passe `sent` → `rejected`, motif facultatif,
  publie `sales.quote_rejected.v1`.
- `POST /quotes/{id}/cancel` : annule un devis `draft` ou `sent`.
- Un devis accepté est en lecture seule : ses lignes ne changent plus.

## 5. Étape 3 — Créer la commande

Deux voies :

1. **Conversion d'un devis accepté** : `POST /quotes/{id}/convert`. Les lignes
   sont copiées avec leur instantané (SKU, nom, unité, prix, TVA, montants).
   Un devis ne se convertit qu'une fois (409 sinon). Le paramètre
   `warehouse_id` s'applique aux lignes stockables.
2. **Création directe** : `POST /orders`. Chaque ligne stockable peut porter
   son `warehouse_id`.

La commande naît `draft`, numérotée `CMD-AAAA-00001` par organisation et par
année. Événement `sales.order_created.v1`, audit `sales.order.created`.
Tant qu'elle est brouillon : modification de l'en-tête et des lignes permise.

**États d'une commande**

| État | Signification | Actions possibles |
|---|---|---|
| `draft` | modifiable | modifier, valider, annuler |
| `validated` | validée, en attente de livraison | livrer (partiel/total), annuler |
| `partially_delivered` | au moins une ligne partiellement livrée | livrer le reste |
| `delivered` | tout est livré | lecture seule |
| `cancelled` | annulée | lecture seule |

**`stock_status`** (suit la réponse des stocks) : `not_required` (aucun
produit stockable), `pending` (réservation demandée), `reserved`,
`refused`. Chaque ligne stockable porte aussi `reservation_status`
(`none`, `pending`, `reserved`, `refused`).

## 6. Étape 4 — Valider et réserver le stock

`POST /orders/{id}/validate` :

1. La commande doit être `draft` et contenir au moins une ligne (422 sinon).
2. Chaque ligne stockable doit nommer un entrepôt (`warehouse_id`), sinon 422.
3. Les lignes stockables passent en `reservation_status = pending`, la
   commande en `stock_status = pending` (ou `not_required`).
4. Publication de `sales.order_validated.v1` avec le format attendu par le
   reporting : `order_id`, `order_number`, `customer_id`, `customer_name`,
   `currency`, `validated_at`, `lines[]` (`product_id`, `product_name`,
   `quantity`, `total_excl_tax`).
5. Si la commande a des lignes stockables, publication de
   `sales.stock_reservation_requested.v1` :
   `sales_order_id`, `lines[]` (`sales_order_line_id`, `product_id`,
   `warehouse_id`, `quantity`).
6. Le module stocks traite la demande dans sa propre transaction, réserve ou
   refuse, puis publie `inventory.stock_reserved.v1` ou
   `inventory.stock_reservation_refused.v1`.
7. Le module ventes écoute ces deux événements (écouteur idempotent
   `TrackStockReservation`) et met à jour la ligne puis `stock_status` de la
   commande. `stock_status` vaut `reserved` quand toutes les lignes stockables
   sont réservées, `refused` dès qu'une est refusée.

## 7. Étape 5 — Livrer

`POST /orders/{id}/deliveries` avec `lines[]` (`order_line_id`, `quantity`) et
facultativement `delivered_at` et `note` :

- la commande doit être `validated` ou `partially_delivered` (409 sinon) ;
- la quantité livrée cumulée ne peut pas dépasser la quantité commandée
  (422 sinon) ;
- un bon de livraison `BL-AAAA-00001` est créé avec ses lignes ;
- la commande devient `partially_delivered`, puis `delivered` quand toutes les
  lignes sont entièrement livrées (avec `delivered_at`) ;
- événement `sales.delivery_recorded.v1` (`delivery_id`, `number`, `order_id`,
  `order_number`, `lines[]`) et audit `sales.delivery.recorded`.

`GET /orders/{id}/deliveries` liste les bons, `GET /deliveries/{id}` donne le
détail d'un bon.

## 8. Étape 6 — Annuler

`POST /orders/{id}/cancel` avec un motif facultatif :

- possible seulement en `draft` ou `validated` et sans aucune quantité déjà
  livrée (409 sinon) ;
- publie `sales.order_cancelled.v1` avec `sales_order_id` : le module stocks
  libère les réservations de la commande ;
- audit `sales.order.cancelled`.

## 9. Étape 7 — Suite de la chaîne

- **Reporting** : reçoit `sales.order_validated.v1` via son événement
  `RecordOrderValidated` et remplit `reporting_fact_sales`. Les indicateurs
  `revenue`, `orders_count`, `ventes_par_client` et `ventes_par_produit`
  deviennent alimentés par de vraies commandes.
- **Facturation (à venir)** : lit une commande par le contrat public
  `Afree\Sales\Contracts\SalesOrderDirectory` (`exists`, `lookup` renvoie
  `SalesOrderSummary` avec numéro, client, statut et total `Money`).

## 10. Événements publiés et écoutés

| Événement | Sens | Contenu principal |
|---|---|---|
| `sales.quote_created.v1` | publié | `quote_id`, `number`, `customer_id`, `total`, `currency` |
| `sales.quote_accepted.v1` | publié | `quote_id`, `number`, `customer_id`, `total`, `currency` |
| `sales.quote_rejected.v1` | publié | `quote_id`, `number`, `reason` |
| `sales.order_created.v1` | publié | `order_id`, `order_number`, `customer_id`, `total`, `currency` |
| `sales.order_validated.v1` | publié (lu par reporting) | `order_id`, `order_number`, `customer_id`, `customer_name`, `currency`, `validated_at`, `lines[]` |
| `sales.order_cancelled.v1` | publié (lu par stocks) | `sales_order_id`, `order_number`, `reason` |
| `sales.stock_reservation_requested.v1` | publié (lu par stocks) | `sales_order_id`, `lines[]` |
| `sales.delivery_recorded.v1` | publié | `delivery_id`, `number`, `order_id`, `order_number`, `lines[]` |
| `inventory.stock_reserved.v1` | écouté | `sales_order_id`, `sales_order_line_id`, `product_id`, `warehouse_id`, `quantity` |
| `inventory.stock_reservation_refused.v1` | écouté | `sales_order_id`, `sales_order_line_id`, `reason` |
| `crm.opportunity_won.v1` | écouté (prépare un devis brouillon) | `opportunity_id`, `partner_id`, `title`, `amount`, `currency` |

## 11. Exemple concret

**Client** : Boulangerie Mvondo (partenaire client actif).
**Date** : 16 décembre 2026. **Devise** : XAF. **TVA** : 19,25 %.
**Produits** : RIZ-25 « Riz 25 kg » (stockable, prix 30,00 XAF HT,
entrepôt principal `0190…0401`) et SRV-LIVRAISON « Livraison » (service,
prix 5,00 XAF HT).

### 1. Devis

`POST /api/v1/sales/quotes`

```json
{
  "customer_id": "<uuid Boulangerie Mvondo>",
  "valid_until": "2027-01-15",
  "lines": [
    { "product_id": "<uuid RIZ-25>", "quantity": "10.000" },
    { "product_id": "<uuid SRV-LIVRAISON>", "quantity": "1.000" }
  ]
}
```

Calculs :

| Ligne | QTé | PU HT | HT | TVA 19,25 % | TTC |
|---|---|---|---|---|---|
| Riz 25 kg | 10,000 | 30,00 | 300,00 | 57,75 | 357,75 |
| Livraison | 1,000 | 5,00 | 5,00 | 0,96 | 5,96 |
| **Total** | | | **305,00** | **58,71** | **363,71** |

Réponse : `201`, `number: DEV-2026-00001`, `status: draft`,
`subtotal: 305.00`, `tax_total: 58.71`, `total: 363.71`.

### 2. Envoi et acceptation

- `POST /quotes/{id}/send` → `status: sent`.
- `POST /quotes/{id}/accept` → `status: accepted`, événement
  `sales.quote_accepted.v1`.

### 3. Commande

`POST /quotes/{id}/convert` avec `{"warehouse_id": "0190…0401"}` :

- `201`, `number: CMD-2026-00001`, `status: draft`, `quote_id` renseigné sur
  la commande, `converted_order_id` renseigné sur le devis ;
- lignes copiées ; la ligne Riz porte `warehouse_id = 0190…0401`,
  `is_storable = true` ; la ligne Livraison porte `is_storable = false`.

### 4. Validation

`POST /orders/{id}/validate` :

- `status: validated`, `stock_status: pending`, `validated_at` renseigné ;
- `sales.order_validated.v1` publié pour le reporting (une ligne de fait de
  vente par ligne : Riz 10,000 / 300,00 ; Livraison 1,000 / 5,00) ;
- `sales.stock_reservation_requested.v1` publié pour le stocks avec la seule
  ligne stockable (Riz, quantité `10.000`, entrepôt `0190…0401`) ;
- le stocks réserve 10 sacs et publie `inventory.stock_reserved.v1` ;
  `TrackStockReservation` met la ligne Riz en `reserved`, puis la commande en
  `stock_status: reserved`.

Si le stock disponible avait été insuffisant (par exemple 4 sacs), le stocks
aurait publié `inventory.stock_reservation_refused.v1` et la commande serait
passée en `stock_status: refused`, sans changer la commande ni sa livraison.

### 5. Livraison

`POST /orders/{id}/deliveries`

```json
{
  "lines": [
    { "order_line_id": "<uuid ligne Riz>", "quantity": "8.000" },
    { "order_line_id": "<uuid ligne Livraison>", "quantity": "1.000" }
  ]
}
```

- `201`, `number: BL-2026-00001` ;
- Riz : livré 8,000 / 10,000, reste 2,000 ; commande
  `status: partially_delivered` ;
- événement `sales.delivery_recorded.v1`.

Nouvelle livraison `POST /orders/{id}/deliveries` avec
`{"lines": [{"order_line_id": "<uuid ligne Riz>", "quantity": "2.000"}]}` :

- `201`, `number: BL-2026-00002` ;
- toutes les lignes sont livrées : `status: delivered`, `delivered_at`
  renseigné.

Une tentative de livrer `"3.000"` sur la ligne Riz restante (2,000) est
refusée avec `422`.

### 6. Annulation (variante)

Si le client annule après validation :

`POST /orders/{id}/cancel` avec `{"reason": "Commande annulée par le client"}`.

- `200`, `status: cancelled`, `cancel_reason` renseigné ;
- événement `sales.order_cancelled.v1` : le stocks libère les 10 sacs
  réservés ;
- si une livraison existe déjà, l'annulation renvoie `409`.
