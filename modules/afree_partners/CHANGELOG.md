# Changelog

Toutes les évolutions notables du module `afree_partners` sont consignées ici.

## [Non publié]

### Ajouté
- Squelette du module et enregistrement comme paquet Composer local.
- Manifeste : permissions des partenaires, contacts et adresses, section de menu et événements publiés.
- Migration de la table des partenaires (`afreepartners_partner`).
- Domaine : statuts `active`/`archived` et exceptions métier (rôle manquant, partenaire inconnu ou archivé).
- Cas d'usage : création, modification, archivage idempotent, lecture et liste paginée avec filtres.
- API CRUD des partenaires sous `/api/v1/partners`, protégée par les permissions `partners.partner.*`.
- Contrat public `PartnerDirectory` (`exists`, `lookup`) et résumé `PartnerSummary`, branché par le manifeste.
- Événements `partners.partner_created.v1`, `partners.partner_updated.v1` et `partners.partner_archived.v1` publiés dans la transaction d'écriture.
- Import CSV ligne à ligne avec rapport (lignes acceptées, refusées et raisons), détection des doublons et journal d'audit.
- Contrat OpenAPI complet du module (partenaires, contacts, adresses, import) vérifié par les tests.
- Tests : CRUD, liste et filtres, contrat et événements (`EventPublisherFake`), import CSV.