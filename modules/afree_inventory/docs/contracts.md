# afree_inventory — Contrats publics et événements

## Règles

- Seul `src/Contracts/` est importable par les autres modules.
- Les quantités sont des chaînes décimales à trois décimales (`"40.000"`), jamais des `float`.
- Le contrat est possédé par `afree_inventory` : un autre module l'importe, aucun ne le redéfinit.

## Qui possède quoi (accord avec l'issue #27 de Maeva)

| Élément | Propriétaire | Statut |
|---|---|---|
| `Contracts\Services\StockQuery` | contrats (issue #34) | interface + faux livrés ici |
| `Contracts\Services\StockReceiver` | contrats (issue #34) | interface + faux livrés ici |
| Implémentation de `StockQuery` et `StockReceiver` | contrats (issue #34, branche `feat/inventory/35-stock-services`) | à venir |
| Tables `inventory_stock_levels`, `inventory_movements` | mouvements (issue #27) | à venir |
| `Domain\MovementType`, `Application\Movements\RecordStockMovement` | mouvements (issue #27) | à venir |
| `Contracts\Events\StockReserved` et les 2 autres | réservations (PR #31) | déjà écrits sur leur branche |

Règle simple : **Maeva écrit le moteur des mouvements, Mégane écrit la porte d'entrée publique.**
`StockReceiver::issue()` et `receive()` appellent `RecordStockMovement` côté implémentation.
`RecordStockMovement` garde son rôle interne et ne devient jamais un contrat importé par sales.

## Lire le stock depuis un autre module

```php
$available = $this->stockQuery->availableQuantity($productId); // "35.000"
$level = $this->stockQuery->levelOf($productId, $warehouseId);  // ?StockLevelSummary
```

## Écrire le stock depuis un autre module

```php
$this->stockReceiver->issue(
    new StockLine($productId, $warehouseId, '2.000'),
    sourceType: 'sales_order',
    sourceId: $orderId,
    actorId: $actorId,
); // @throws InsufficientStock -> HTTP 409
```

`startTracking()` et `stopTracking()` sont idempotents. `issue()` et `receive()` écrivent
un mouvement par appel : ils ne dédupliquent pas, l'appelant évite de rejouer un appel.

## Dans un test, sans base de données

```php
$inventoryFakes = InventoryFakes::withDemoData();
$inventoryFakes->registerInContainer($this->app);
```

## Dans un listener interne (catalogue → stock)

```php
$this->stockReceiver->startTracking($productId);
$this->stockReceiver->stopTracking($productId, 'catalog.product_archived');
```

## Branchement à faire au moment de l'implémentation (branche `feat/inventory/35-stock-services`)

Les listeners sont écrits et prêts, mais **pas encore déclarés** : le `module.json` du module
est modifié en même temps par la branche réservations, on évite donc la collision.
Quand les tables et l'implémentation existent, ajouter dans `modules/afree_inventory/module.json` :

```json
"services": {
    "Afree\\Inventory\\Contracts\\Services\\StockQuery": "Afree\\Inventory\\Infrastructure\\EloquentStockQuery",
    "Afree\\Inventory\\Contracts\\Services\\StockReceiver": "Afree\\Inventory\\Infrastructure\\EloquentStockReceiver"
},
"events": {
    "subscribes": {
        "catalog.product_created.v1": ["Afree\\Inventory\\Listeners\\StartStockingProduct"],
        "catalog.product_archived.v1": ["Afree\\Inventory\\Listeners\\StopStockingArchivedProduct"]
    }
}
```

Ne pas déclarer un service avant que sa classe d'implémentation existe : `ModuleServiceProvider`
lève une `ModuleStateException` au démarrage si le binding est invalide.

## Événements écoutés

| Clé | Événement typé | Listener | Effet |
|---|---|---|---|
| `catalog.product_created.v1` | `Afree\Catalog\Contracts\Events\ProductCreated` | `StartStockingProduct` | démarre le suivi si le produit est `storable` |
| `catalog.product_archived.v1` | `Afree\Catalog\Contracts\Events\ProductArchived` | `StopStockingArchivedProduct` | arrête le suivi, garde le stock |
