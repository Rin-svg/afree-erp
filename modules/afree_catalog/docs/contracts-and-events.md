# afree_catalog — Contrats publics, événements et historique

## Règles

- Seul `src/Contracts/` est importable par les autres modules.
- Les montants et quantités sont des chaînes décimales (`"30.00"`, `"5.000"`), jamais des `float`.
- Toute modification incompatible d'un DTO ou d'un événement passe par une issue `contract-change` ; le test `CatalogPublicContractsStabilityTest` échoue sinon.

## Publier un événement depuis un cas d'usage

```php
return $this->database->transaction(function () use ($productId, $command): ProductSummary {
    $productBefore = $this->productQuery->getById($productId);
    $productAfter = /* mise à jour du produit */;

    $productUpdated = $this->catalogEventFactory->productUpdated($productBefore, $productAfter, $actorId);
    if ($productUpdated !== null) {
        $this->eventPublisher->publish($productUpdated);
    }

    $productPriceChanged = $this->catalogEventFactory->productPriceChanged($productBefore, $productAfter, $actorId);
    if ($productPriceChanged !== null) {
        $this->eventPublisher->publish($productPriceChanged);
    }

    return $productAfter;
});
```

L'événement est écrit dans l'outbox avec les données : il n'est livré que si la transaction est validée.

## S'abonner depuis un autre module

Dans le `module.json` du module consommateur :

```json
"events": {
    "subscribes": {
        "catalog.product_archived.v1": ["Afree\\Inventory\\Listeners\\StopStockingArchivedProduct"]
    }
}
```

Le listener reçoit un `EventEnvelope` ; `ProductArchived::fromPayload($event->payload)` redonne l'objet typé.

## Historique

| Colonne | Contenu |
|---|---|
| `message_id` | identifiant du message de l'outbox (unique) |
| `action` | `created`, `updated`, `price_changed`, `archived` |
| `field_changes` | liste `{field_name, old_value, new_value}` |
| `sale_price_after` | rempli pour `created` et `price_changed` : sert à `salePriceAt()` |
| `occurred_at`, `correlation_id` | repris de l'enveloppe de l'événement |
