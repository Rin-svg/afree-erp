# Changelog

Toutes les évolutions notables du module `afree_billing` sont consignées ici.

## [Non publié]

### Ajouté
- Manifeste du module : dépendances `afree_base`, `afree_partners` et `afree_catalog`, permissions `billing.*`, section de menu `/billing`, événements publiés et contrat public `BillingOrderDirectory`.
- Migrations des tables `afreebilling_order`, `afreebilling_order_line`, `afreebilling_receipt` et `afreebilling_receipt_line`, préfixées et réversibles.
- Domaine : cycle de vie des commandes (brouillon, soumise, approuvée, refusée, réceptionnée, clôturée, annulée), exceptions métier (introuvable, conflit de statut, règle non respectée).
- Cas d'usage : création, modification, lignes, soumission, approbation, refus avec motif, annulation, clôture, réception totale ou partielle, listes filtrées.
- Fournisseur vérifié par `PartnerDirectory` et produits par `ProductQuery`, avec instantané de produit sur les lignes ; aucune clé étrangère entre modules.
- Numérotation sans trou des commandes (`BC`) et des bons de réception (`BR`) par `DocumentNumberer`.
- Montants en `Money` (`numeric(14,2)`) et quantités en chaînes décimales (`numeric(14,3)`), devise par défaut configurable (`default_currency`, `XAF` sinon).
- API REST sous `/api/v1/billing` et contrat OpenAPI complet.
- Événements `billing.order_created.v1`, `billing.order_submitted.v1`, `billing.order_approved.v1`, `billing.order_rejected.v1`, `billing.order_cancelled.v1`, `billing.order_received.v1` et `billing.order_closed.v1`, publiés dans la transaction d'écriture.
- Écrans web sous `/billing` : liste, création, fiche, lignes, approbation, refus, annulation, clôture et réception ; traductions françaises et anglaises.
- Tests de l'API, des réceptions, du contrat, des événements et des écrans web.
