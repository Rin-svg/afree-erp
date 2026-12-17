# Changelog

Toutes les évolutions notables du module `afree_crm` sont consignées ici.

## [Non publié]

### Ajouté
- Responsables : `owner_user_id` sur les prospects et les opportunités, `assigned_user_id` sur les activités, choisis parmi les utilisateurs actifs de l'organisation (contrat `AccountAdministration`), l'utilisateur courant par défaut ; sélection et affichage dans les écrans, champs de l'API.
- Notifications par e-mail (contrat `NotificationSender`), après validation de la transaction et jamais à l'auteur de l'action : attribution d'un prospect, d'une opportunité ou d'une activité, opportunité gagnée ou perdue.
- Lien avec les Ventes : la fiche d'une opportunité gagnée signale le devis brouillon préparé par `afree_sales` à partir de `crm.opportunity_won.v1`.

### Modifié
- Devise unique (périmètre MVP) : une devise différente de la devise du CRM (`default_currency`, `XAF` sinon) est refusée ; le champ devise des formulaires est en lecture seule.

## 0.1.0 — 2026-12-15

### Ajouté
- Manifeste du module : dépendances `afree_base` et `afree_partners`, permissions `crm.*`, section de menu `/crm`, événements publiés et contrat public `OpportunityDirectory`.
- Migrations des tables `afreecrm_lead`, `afreecrm_opportunity` et `afreecrm_activity`, préfixées et réversibles.
- Domaine : statuts et origines des prospects, étapes du pipeline avec probabilités par défaut, types d'activité, exceptions métier (introuvable, clos, règle non respectée).
- Cas d'usage des prospects : création, modification, liste filtrée, conversion en client de Partenaires (avec ouverture facultative d'une opportunité), disqualification.
- Cas d'usage des opportunités : ouverture, modification, changement d'étape, gain, perte, liste filtrée, résumé du pipeline par étape et par devise.
- Cas d'usage des activités : ajout, réalisation idempotente, suppression, liste triée.
- Montants en `numeric(14,2)` et `Money`, devise par défaut configurable (`default_currency`, `XAF` sinon).
- API REST sous `/api/v1/crm` et contrat OpenAPI complet.
- Événements `crm.lead_created.v1`, `crm.lead_converted.v1`, `crm.lead_disqualified.v1`, `crm.opportunity_created.v1`, `crm.opportunity_stage_changed.v1`, `crm.opportunity_won.v1` et `crm.opportunity_lost.v1`, publiés dans la transaction d'écriture.
- Écrans web sous `/crm` : pipeline en colonnes, prospects, opportunités, étapes, gain et perte, activités ; traductions françaises et anglaises.
- Tests de l'API, du contrat, des événements et des écrans web.
