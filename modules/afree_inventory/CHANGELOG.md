# Changelog — afree_inventory

## 0.1.0 — non publiée

- Squelette du module : manifeste, provider, route de santé et contrat OpenAPI.
- Permissions du module déclarées.
- Table `inventory_warehouses`.
- API des entrepôts : lister, consulter, créer, modifier, archiver (`/inventory/warehouses`), avec un seul entrepôt par défaut par organisation et un code unique.
- Inventaire physique : saisie des quantités comptées (brouillon), validation qui calcule les écarts avec le stock théorique et enregistre un mouvement d'ajustement par écart, annulation (`/inventory/adjustments`).
- Alertes de stock : seuil minimal par produit et entrepôt (`/inventory/thresholds`), liste des produits sous leur seuil (`/inventory/stock-alerts`), événement `inventory.stock_level_low.v1` publié une seule fois par passage sous le seuil.
- Ajustements et alertes branchés sur le vrai stock : stock théorique et disponible lus dans `inventory_stock_levels`, écarts d'inventaire enregistrés par `RecordStockMovement`, alerte de seuil vérifiée après chaque mouvement.
- Écran web des entrepôts (`/inventory/warehouses`, menu « Entrepôts ») : liste, recherche, création, modification et archivage avec confirmation.
- Écran web des alertes de stock (`/inventory/alerts`, menu « Alertes de stock ») : produits sous leur minimum avec le manque à commander, seuils fixés, modifiés et supprimés par formulaire.
- Écran web des inventaires (`/inventory/stocktakes`, menu « Inventaires ») : feuille de comptage par entrepôt, brouillon, validation qui corrige le stock réel, annulation.
- Stock prévisionnel (`/inventory/forecast`, menu « Stock prévisionnel ») : en stock − réservé + à recevoir, comparé au seuil minimum. Réceptions attendues (`inventory_expected_receipts`) avec bouton « Réceptionner » qui fait entrer le stock.
