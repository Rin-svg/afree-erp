# Changelog

## 0.1.0 — 2026-12-16

Première version du module `afree_sales`.

- Devis : création, modification, lignes, envoi, acceptation, refus,
  annulation, conversion en commande ; numérotation `DEV-AAAA-00001`.
- Commandes clients : création directe ou depuis un devis, lignes, validation,
  annulation ; numérotation `CMD-AAAA-00001`.
- Validation : publication de `sales.order_validated.v1` (reporting) et de
  `sales.stock_reservation_requested.v1` (stocks).
- Écoute de `inventory.stock_reserved.v1` et
  `inventory.stock_reservation_refused.v1` : suivi du statut de stock des
  lignes et de la commande.
- Livraisons partielles et totales ; numérotation `BL-AAAA-00001`.
- Contrat public `SalesOrderDirectory` et événements versionnés.
- API REST documentée dans `docs/openapi.yaml`, tests.
- Écrans web sous `/sales` : vue d’ensemble, devis (liste, création, fiche, lignes, envoi, acceptation, refus, annulation, conversion), commandes (liste, création, fiche, lignes, validation, annulation), livraisons ; traductions françaises et anglaises.
