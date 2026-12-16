# afree_inventory — Contrats publics et événements

## Règles

- Seul `src/Contracts/` est importable par les autres modules.
- Les quantités sont des chaînes décimales à trois décimales (`"40.000"`), jamais des `float`.
- Le contrat est possédé par `afree_inventory` : un autre module l'importe, aucun ne le redéfinit.

## Qui possède quoi (accord avec l'issue #27 de Maeva)

| Élément | Propriétaire | Statut |
|---|---|---|
| `Contracts\Services\StockQuery` | contrats (issue #34) | interface + faux livrés (branche `feat/inventory/34-contracts`) |
| `Contracts\Services\StockReceiver` | contrats (issue #34) | interface + faux livrés (branche `feat/inventory/34-contracts`) |
| `Infrastructure\EloquentStockQuery`, `Infrastructure\EloquentStockReceiver` | contrats (issue #34) | livrés dans cette branche (`feat/inventory/35-stock-services`) |
| Table `inventory_stock_trackings` | contrats (issue #34) | livrée dans cette branche |
| Tables `inventory_stock_levels`, `inventory_movements` | mouvements (issue #27) | à venir |
| `Domain\MovementType`, `Application\Movements\RecordStockMovement` | mouvements (issue #27) | à venir |
| `Contracts\Events\StockReserved` et les 2 autres | réservations (PR #31) | déjà écrits sur leur branche |

Règle simple : **Maeva écrit le moteur des mouvements, Mégane écrit la porte d'entrée publique.**
`EloquentStockReceiver::issue()` et `receive()` appellent `RecordStockMovement`.
`RecordStockMovement` garde son rôle interne et ne devient jamais un contrat importé par sales.

## Lire le stock depuis un autre module

```php
$available = $this->stockQuery->availableQuantity($productId); // "35.000"
$level = $this->stockQuery->levelOf($productId, $warehouseId);  // ?StockLevelSummary
```

`EloquentStockQuery` lit `inventory_stock_levels` joint aux entrepôts non supprimés
(`inventory_warehouses.deleted_at IS NULL`), filtrés sur l'organisation courante.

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
un mouvement par appel : ils ne dédupliquent pas. L'appelant ne rejoue pas un même appel
(idempotence de son événement, comme `Idempotency` pour les listeners).

`EloquentStockReceiver` :

- refuse une quantité invalide avec `InvalidArgumentException('inventory.invalid_quantity')` ;
- appelle `RecordStockMovement` avec `MovementType::Out` (`issue`) ou `MovementType::In` (`receive`) ;
- convertit l'erreur `inventory.insufficient_stock` du moteur en `Contracts\Exceptions\InsufficientStock` ;
- garde le suivi dans `inventory_stock_trackings` (`startTracking` / `stopTracking`).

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

## Branchement à faire quand `module.json` est libre

Les classes d'implémentation et les listeners existent, mais **rien n'est encore déclaré** :
le `module.json` du module est modifié en même temps par la branche réservations, et
`InventoryServiceProvider.php` aussi. Pour ne créer aucun conflit, aucune des deux branches
de contrats ne touche ces fichiers.

Quand la branche réservations est fusionnée (et que la branche mouvements #27 a livré ses
classes et ses tables), ajouter dans `modules/afree_inventory/module.json` :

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

## Limites connues (à revoir avec l'équipe)

- **Rien n'est branché** : sans `services` et `events.subscribes` dans `module.json`, aucune de
  ces classes n'est utilisée et les listeners ne tournent pas. C'est volontaire pour éviter un
  conflit avec la branche réservations.
- **Dépendance à #27** : `RecordStockMovement`, `MovementType` et les tables de stock ne sont pas
  sur `main`. La lecture et l'écriture échouent donc tant que la branche mouvements n'est pas
  fusionnée. Ses migrations sont encore vides.
- **Traduction fragile** : le manque de stock est reconnu par la chaîne
  `'inventory.insufficient_stock'`. Si le moteur change ce message, le contrat public renvoie
  une `DomainException` non prévue. Le mieux est que `RecordStockMovement` lève directement
  `InsufficientStock`.
- **Pas de déduplication** : deux appels `issue()` identiques écrivent deux sorties. La clé
  `sourceType` + `sourceId` ne suffit pas (deux lignes du même produit dans une commande) et ne
  protège pas d'une course entre deux workers.
- **Table de suivi sans lecteur** : `inventory_stock_trackings` est écrite mais aucune requête ne
  la lit encore. Elle ne sera utile qu'avec un écran ou une règle qui s'appuie sur « suivi arrêté ».
- **Aucun test** : les tests du projet ne couvrent ni l'implémentation ni les listeners.
