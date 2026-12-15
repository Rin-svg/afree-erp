# Changelog

Toutes les évolutions notables du module `afree_partners` sont consignées ici.

## [Non publié]

### Ajouté
- Recherche des clients actifs via le contrat public `PartnerDirectory`, pour permettre aux modules consommateurs de sélectionner un client sans lire les tables internes.
- Squelette du module et enregistrement comme paquet Composer local.
- Manifeste : permissions des partenaires, contacts et adresses, section de menu et événements publiés.
- Migration de la table des partenaires (`afreepartners_partner`).
- Migration des tables des contacts (`afreepartners_contact`) et des adresses (`afreepartners_address`).
- Domaine : statuts `active`/`archived` et exceptions métier (rôle manquant, nom vide, partenaire inconnu ou archivé).
- Cas d'usage : création, modification, archivage idempotent, lecture et liste paginée avec filtres.
- Cas d'usage des contacts et adresses : contact principal unique, adresse par défaut par type, refus des modifications sur un partenaire archivé.
- API CRUD des partenaires sous `/api/v1/partners`, protégée par les permissions `partners.partner.*`.
- API des contacts et adresses sous `/api/v1/partners/{partner}/…`, protégée par les permissions `partners.contact.*` et `partners.address.*`.
- Contrat public `PartnerDirectory` (`exists`, `lookup`, recherche des clients actifs) et résumé `PartnerSummary`, branché par le manifeste.
- Événements `partners.partner_created.v1`, `partners.partner_updated.v1` et `partners.partner_archived.v1` publiés dans la transaction d'écriture.
- Import CSV ligne à ligne avec rapport (lignes acceptées, refusées et raisons), détection des doublons et journal d'audit.
- Contrat OpenAPI complet du module (partenaires, contacts, adresses, import) vérifié par les tests.
- Tests : CRUD, liste et filtres, contrat et événements (`EventPublisherFake`), import CSV, contacts et adresses.
- Écrans web du module sous `/partners` : liste avec filtres, création, fiche, modification, archivage, contacts, adresses et import CSV avec rapport.
- Traductions françaises et anglaises des écrans (`partners::ui.*`).
- Tests des écrans web : permissions, règles métier, contacts et adresses, import, isolation par organisation.

### Corrigé
- Un nom vide ou composé d'espaces est refusé à la modification d'un partenaire.
- `str_getcsv` reçoit explicitement `escape: ''`, pour éviter la dépréciation de PHP 8.4 et 8.5.
- Le paquet déclare `illuminate/database`, `illuminate/http` et `illuminate/validation`.
- Le socle rafraîchit la table des noms de routes après le chargement des routes d'un module, pour que `route('partners.*')`, `Route::has()` et le menu fonctionnent.

### Documentation
- Routes des contacts et adresses, colonnes de leurs tables et version OpenAPI alignée sur le manifeste.
