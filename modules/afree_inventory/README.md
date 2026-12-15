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

## Réservations

Conformément à l'ADR 0005, la réservation de stock ne s'exécute pas dans la transaction
de sales : sales publie une demande, ce module réserve dans sa propre transaction puis
publie une confirmation ou un refus. Les noms d'événements sont à définir avec le groupe sales.

## Tables

| Table | Statut |
|---|---|
| `inventory_warehouses` | livrée |
| `inventory_stock_levels`, `inventory_movements` | à venir |
| `inventory_reservations` | à venir |
| `inventory_adjustments`, `inventory_adjustment_lines` | à venir |
| `inventory_stock_thresholds` | livrée |
