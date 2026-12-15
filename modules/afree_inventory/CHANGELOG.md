# Changelog — afree_inventory

## 0.1.0 — non publiée

- Squelette du module : manifeste, provider, route de santé et contrat OpenAPI.
- Permissions du module déclarées.
- Table `inventory_warehouses`.
- API des entrepôts : lister, consulter, créer, modifier, archiver (`/inventory/warehouses`), avec un seul entrepôt par défaut par organisation et un code unique.
- Inventaire physique : saisie des quantités comptées (brouillon), validation qui calcule les écarts avec le stock théorique et enregistre un mouvement d'ajustement par écart, annulation (`/inventory/adjustments`).
