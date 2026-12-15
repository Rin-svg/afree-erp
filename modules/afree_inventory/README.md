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
