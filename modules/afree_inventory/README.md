# afree_inventory

Module 4 d'Afree-ERP : stocks et mouvements d'inventaire (entrepôts, niveaux de stock,
mouvements, réservations, inventaires physiques et seuils d'alerte).

Dépendances requises : `afree_base`, `afree_catalog`. Seul `src/Contracts/` peut être
importé par les autres modules.

## Installation

```bash
composer update afree/inventory
php artisan afree:modules:validate
php artisan afree:modules:install afree_inventory
php artisan afree:modules:activate afree_inventory
```

Après activation : `GET /api/v1/inventory/health`.

## Permissions

| Code | Rôle |
|---|---|
| `inventory.stock.read` | Consulter les niveaux de stock |
| `inventory.movement.create` | Enregistrer un mouvement |
| `inventory.reservation.manage` | Gérer les réservations |
| `inventory.adjustment.create` | Créer un ajustement d'inventaire |
| `inventory.adjustment.validate` | Valider un ajustement |
| `inventory.warehouse.manage` | Gérer les entrepôts |
| `inventory.alert.manage` | Gérer les seuils d'alerte de stock |

## Entrepôts

| Méthode et route | Permission | Effet |
|---|---|---|
| `GET /api/v1/inventory/warehouses` | `inventory.stock.read` | Liste les entrepôts actifs, celui par défaut en premier |
| `GET /api/v1/inventory/warehouses/{id}` | `inventory.stock.read` | Détail d'un entrepôt |
| `POST /api/v1/inventory/warehouses` | `inventory.warehouse.manage` | Crée un entrepôt |
| `PATCH /api/v1/inventory/warehouses/{id}` | `inventory.warehouse.manage` | Modifie les champs envoyés |
| `DELETE /api/v1/inventory/warehouses/{id}` | `inventory.warehouse.manage` | Archive l'entrepôt |

Règles : le code est enregistré en majuscules et unique parmi les entrepôts actifs de
l'organisation (sinon 409). Le premier entrepôt devient l'entrepôt par défaut ; il y en a
toujours exactement un. Archiver l'entrepôt par défaut transfère ce rôle au plus ancien
entrepôt restant.

### Écran web

Menu **Applications → Entrepôts** (`/inventory/warehouses`) :

| Page | Permission | Effet |
|---|---|---|
| `GET /inventory/warehouses` | `inventory.stock.read` | Liste des entrepôts actifs ou archivés, recherche, nombre de produits en stock |
| `GET /inventory/warehouses/create` | `inventory.warehouse.manage` | Formulaire de création |
| `GET /inventory/warehouses/{id}/edit` | `inventory.warehouse.manage` | Formulaire de modification |
| `POST /inventory/warehouses/{id}/archive` | `inventory.warehouse.manage` | Archivage, après confirmation |

L'écran utilise les mêmes cas d'usage que l'API : mêmes règles de code et d'entrepôt par
défaut. Un code déjà pris ou invalide renvoie au formulaire avec un message en français.

## Inventaire physique et ajustements

1. `POST /api/v1/inventory/adjustments` (`inventory.adjustment.create`) : enregistre les
   quantités comptées dans un entrepôt. C'est un brouillon : le stock ne change pas.
2. `POST /api/v1/inventory/adjustments/{id}/validate` (`inventory.adjustment.validate`) :
   pour chaque produit, écart = compté − stock théorique. Chaque écart non nul devient un
   mouvement d'ajustement. Tout se fait dans une seule transaction.
3. `POST /api/v1/inventory/adjustments/{id}/cancel` : annule un brouillon.

Un inventaire validé ou annulé ne peut plus changer (409). La permission de valider est
distincte de celle de compter : la personne qui compte n'est pas forcément celle qui valide.

Le calcul passe par deux interfaces (`Application/Adjustments/StockLevels` et
`StockMovements`), branchées dans `InventoryServiceProvider` sur `inventory_stock_levels` et
sur `RecordStockMovement`. Tant que ce service n'accepte pas de quantité négative, un écart
négatif est enregistré comme une sortie (`out`) et un écart positif comme une entrée (`in`),
avec `source_type = inventory.adjustment`.

### Écran web des inventaires

Menu **Applications → Inventaires** (`/inventory/stocktakes`) :

| Page | Permission | Effet |
|---|---|---|
| `GET /inventory/stocktakes` | `inventory.stock.read` | Liste des inventaires (brouillon, validé, annulé), filtrable par état |
| `GET /inventory/stocktakes/create?warehouse={id}` | `inventory.adjustment.create` | Feuille de comptage : produits de l'entrepôt avec leur stock théorique, plus une ligne pour un produit trouvé en plus |
| `POST /inventory/stocktakes` | `inventory.adjustment.create` | Enregistre le brouillon (seules les quantités saisies comptent) |
| `GET /inventory/stocktakes/{id}` | `inventory.stock.read` | Détail : théorique, compté, écart (prévu en brouillon, figé après validation) |
| `POST /inventory/stocktakes/{id}/validate` | `inventory.adjustment.validate` | Valide et corrige le stock réel, après confirmation |
| `POST /inventory/stocktakes/{id}/cancel` | `inventory.adjustment.create` | Annule le brouillon sans toucher au stock |

## Alertes de stock

| Méthode et route | Permission | Effet |
|---|---|---|
| `GET /api/v1/inventory/thresholds` | `inventory.stock.read` | Liste les seuils |
| `POST /api/v1/inventory/thresholds` | `inventory.alert.manage` | Définit ou modifie le seuil d'un produit dans un entrepôt |
| `DELETE /api/v1/inventory/thresholds/{id}` | `inventory.alert.manage` | Supprime un seuil |
| `GET /api/v1/inventory/stock-alerts` | `inventory.stock.read` | Produits actuellement sous leur seuil |

`CheckStockLevel` compare le stock disponible au minimum. Il doit être appelé après chaque
changement de stock (mouvement, réservation). L'événement `inventory.stock_level_low.v1` est
publié **une seule fois** quand le stock passe sous le seuil ; il est réarmé quand le stock
remonte au minimum. Le stock disponible est lu à travers l'interface
`Application/Alerts/AvailableStock`.

`RecordStockMovement` appelle `CheckStockLevel` après chaque mouvement. Les réservations ne
déclenchent pas encore la vérification.

### Écran web des alertes

Menu **Applications → Alertes de stock** (`/inventory/alerts`) :

| Page | Permission | Effet |
|---|---|---|
| `GET /inventory/alerts` | `inventory.stock.read` | Produits sous leur minimum (disponible, minimum, manque, date d'alerte) et liste des seuils, filtrable par entrepôt |
| `POST /inventory/alerts/thresholds` | `inventory.alert.manage` | Fixe ou remplace le seuil d'un produit dans un entrepôt |
| `POST /inventory/alerts/thresholds/{id}/delete` | `inventory.alert.manage` | Supprime un seuil, après confirmation |

Le stock minimum accepte la virgule ou le point (`12,5` ou `12.5`). Un produit déjà sous
son nouveau minimum déclenche l'alerte immédiatement.

## Stock prévisionnel et réceptions attendues

Menu **Applications → Stock prévisionnel** (`/inventory/forecast`).

**Prévisionnel = en stock − réservé (commandes clients) + à recevoir**, par produit et par
entrepôt, comparé au stock minimum : *Rupture prévue* (prévisionnel ≤ 0), *Sous le seuil*
(avec la quantité à commander) ou *Suffisant*.

Les **réceptions attendues** (`inventory_expected_receipts`) enregistrent la marchandise
commandée et pas encore arrivée : produit, entrepôt, quantité, bon de commande, date prévue.
Elles ne changent pas le stock réel ; **Réceptionner** crée un mouvement d'entrée
(`source_type = inventory.expected_receipt`), une seule fois, ce qui revérifie aussi les seuils.

| Page | Permission | Effet |
|---|---|---|
| `GET /inventory/forecast` | `inventory.stock.read` | Prévision par produit et réceptions attendues, filtrables par entrepôt |
| `POST /inventory/forecast/receipts` | `inventory.movement.create` | Enregistre une réception attendue |
| `POST /inventory/forecast/receipts/{id}/receive` | `inventory.movement.create` | Fait entrer la marchandise en stock |
| `POST /inventory/forecast/receipts/{id}/cancel` | `inventory.movement.create` | Annule la réception attendue |

Les événements du module Achats ne transmettent pas encore les produits ni les quantités :
quand ce sera le cas, un écouteur pourra créer les réceptions attendues automatiquement.

## Réservations

Conformément à l'ADR 0005, la réservation de stock ne s'exécute pas dans la transaction
de sales : sales publie une demande, ce module réserve dans sa propre transaction puis
publie une confirmation ou un refus. Les noms d'événements sont à définir avec le groupe sales.
L'interface actuellement disponible pour les réservations est `GET /inventory`. L'aperçu
générique « Stocks » n'est pas proposé dans le tableau de bord tant que l'écran métier complet
n'est pas développé.

## Tables

| Table | Statut |
|---|---|
| `inventory_warehouses` | livrée |
| `inventory_stock_levels`, `inventory_movements` | à venir |
| `inventory_reservations` | livrée |
| `inventory_adjustments`, `inventory_adjustment_lines` | à venir |
| `inventory_stock_thresholds` | livrée |
| `inventory_expected_receipts` | livrée |
