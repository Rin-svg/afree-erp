# Changelog — afree_inventory

## 0.1.0 — non publiée

- Squelette du module : manifeste, provider, route de santé et contrat OpenAPI.
- Permissions du module déclarées.
- Table `inventory_warehouses`.
- API des entrepôts : lister, consulter, créer, modifier, archiver (`/inventory/warehouses`), avec un seul entrepôt par défaut par organisation et un code unique.
- Alertes de stock : seuil minimal par produit et entrepôt (`/inventory/thresholds`), liste des produits sous leur seuil (`/inventory/stock-alerts`), événement `inventory.stock_level_low.v1` publié une seule fois par passage sous le seuil.
