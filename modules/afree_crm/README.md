# afree_crm

Module **CRM** d'Afree-ERP : prospects, opportunités, activités commerciales et pipeline de ventes. Il couvre le début du cycle commercial (`prospect → client`) et prépare la suite (`devis → commande`) en publiant ses événements pour le module Ventes.

Dépendances requises : `afree_base` et `afree_partners`. Les clients viennent du module Partenaires et ne sont lus que par son contrat public `PartnerDirectory` : aucune table, aucun modèle et aucune clé étrangère du module Partenaires ne sont utilisés (contrôlé par Deptrac).

## Ce que le module contient

| Élément | Où le trouver | État |
|---|---|---|
| Manifeste : permissions, section de menu, événements publiés, contrat public | `module.json` | fait |
| Tables des prospects, opportunités et activités, préfixées `afreecrm_` et réversibles | `migrations/` | fait |
| Domaine : statuts, origines, étapes du pipeline, types d'activité, exceptions métier | `src/Domain/` | fait |
| Cas d'usage (une transaction par cas d'usage, outbox et audit dans la même transaction) | `src/Application/` | fait |
| API REST et contrat OpenAPI | `src/Http/`, `routes/api.php`, `docs/openapi.yaml` | fait |
| Écrans web (pipeline, prospects, opportunités, activités) | `src/Http/Web/`, `routes/web.php`, `resources/views/`, `public/css/crm.css` | fait |
| Contrat public et événements | `src/Contracts/` | fait |
| Traductions françaises et anglaises | `resources/lang/{fr,en}/ui.php` | fait |
| Tests | `tests/Feature/Crm*Test.php` | fait |

## Règles métier

**Prospects.** Un prospect naît `new`, puis passe à `contacted` et `qualified`. Il est clos par l'une des deux actions suivantes, et devient alors en lecture seule :

- **conversion** (`converted`) : le prospect est rattaché à un client **actif** du module Partenaires (rôle client obligatoire, même organisation). Ses opportunités ouvertes sans client suivent ce client, et une opportunité peut être ouverte dans la même transaction. Le client est créé au préalable dans Partenaires : le CRM n'écrit jamais dans les tables d'un autre module ([ADR 0005](../../docs/adr/0005-transactions-inter-modules.md)) ;
- **disqualification** (`disqualified`) : la raison est obligatoire et les opportunités ouvertes du prospect sont perdues avec la même raison.

**Opportunités.** Une opportunité suit un prospect, un client actif, ou les deux ; un prospect converti prête son client et un prospect disqualifié n'en reçoit plus. Étapes ouvertes : `prospecting` (10 %), `qualification` (25 %), `proposal` (50 %), `negotiation` (75 %) ; la probabilité de l'étape s'applique si aucune n'est donnée. Les étapes `won` (100 %) et `lost` (0 %) ferment l'opportunité :

- une opportunité **gagnée** doit être rattachée à un client actif ;
- une opportunité **perdue** exige une raison.

**Montants.** Chaînes décimales `numeric(14,2)` manipulées avec l'objet-valeur `Money`, jamais de flottants ; un montant n'est jamais négatif. Sans devise, la devise par défaut du CRM s'applique : paramètre de module `default_currency` (`ModuleSettings`), sinon `XAF`. Le montant pondéré vaut `montant × probabilité`, arrondi au centime supérieur à partir de la demie. Les totaux du pipeline sont séparés par devise.

**Activités.** Appel, e-mail, rendez-vous, tâche ou note, rattaché à exactement un prospect ou une opportunité. Une note est enregistrée comme réalisée. Terminer une activité est idempotent ; une activité en retard (échéance passée, non réalisée) est signalée. Les activités restent possibles sur un dossier clos, pour garder l'historique.

## Interface web

Les écrans vivent sous `/crm` et réutilisent le layout partagé, les mêmes cas d'usage que l'API et les styles du module Partenaires.

| Méthode et chemin | Permission | Écran |
|---|---|---|
| `GET /` | `crm.opportunity.read` | pipeline : une colonne par étape ouverte, totaux et montants pondérés, affaires closes |
| `GET /leads`, `GET /leads/{lead}` | `crm.lead.read` | liste filtrable (`q`, `status`, `source`) et fiche du prospect |
| `GET /leads/create`, `POST /leads` | `crm.lead.create` | création |
| `GET /leads/{lead}/edit`, `PATCH /leads/{lead}` | `crm.lead.update` | modification (refusée si clos) |
| `POST /leads/{lead}/convert`, `POST /leads/{lead}/disqualify` | `crm.lead.convert` | conversion en client, disqualification |
| `GET /opportunities`, `GET /opportunities/{opportunity}` | `crm.opportunity.read` | liste filtrable (`q`, `stage`) et fiche |
| `GET /opportunities/create`, `POST /opportunities` | `crm.opportunity.create` | ouverture (`?lead=` pour partir d'un prospect) |
| `GET …/edit`, `PATCH /opportunities/{opportunity}`, `POST …/stage` | `crm.opportunity.update` | modification et changement d'étape |
| `POST …/win`, `POST …/lose` | `crm.opportunity.close` | gagner, perdre |
| `POST /leads/{lead}/activities`, `POST /opportunities/{opportunity}/activities`, `POST /activities/{activity}/complete`, `DELETE /activities/{activity}` | `crm.activity.manage` | activités (la lecture demande `crm.activity.read`) |

Les textes affichés sont dans `resources/lang/fr` et `resources/lang/en` (clés `crm::ui.*`) ; les deux langues gardent exactement les mêmes clés.

**Limite connue.** Le contrat `PartnerDirectory` ne permet que `exists` et `lookup` : il n'existe pas encore de recherche de clients. Les formulaires demandent donc l'identifiant du client (visible dans l'adresse de sa fiche, `…/partners/<identifiant>`) et affichent ensuite son nom. Une méthode de recherche ajoutée au contrat de Partenaires (par RFC/ADR) permettra une liste déroulante.

## API

Toutes les routes vivent sous `/api/v1/crm`. Elles demandent un jeton Sanctum, sauf `/health`. Le contrat complet est dans [`docs/openapi.yaml`](docs/openapi.yaml), vérifié par les tests.

| Méthode et chemin | Permission | Rôle |
|---|---|---|
| `GET /leads`, `GET /leads/{lead}` | `crm.lead.read` | lister (filtres `status`, `source`, `q`, `per_page`), consulter |
| `POST /leads` | `crm.lead.create` | créer |
| `PATCH /leads/{lead}` | `crm.lead.update` | modifier (409 si clos) |
| `POST /leads/{lead}/convert` | `crm.lead.convert` | convertir (`partner_id`, `opportunity` facultative) |
| `POST /leads/{lead}/disqualify` | `crm.lead.convert` | disqualifier (`reason`) |
| `GET /pipeline` | `crm.opportunity.read` | résumé par étape et par devise |
| `GET /opportunities`, `GET /opportunities/{opportunity}` | `crm.opportunity.read` | lister (filtres `stage`, `open`, `partner_id`, `lead_id`, `q`, `per_page`), consulter |
| `POST /opportunities` | `crm.opportunity.create` | ouvrir |
| `PATCH /opportunities/{opportunity}` | `crm.opportunity.update` | modifier (409 si close) |
| `POST /opportunities/{opportunity}/stage` | `crm.opportunity.update` | changer d'étape ouverte |
| `POST /opportunities/{opportunity}/win`, `…/lose` | `crm.opportunity.close` | gagner, perdre |
| `GET /leads/{lead}/activities`, `GET /opportunities/{opportunity}/activities` | `crm.activity.read` | lister (à faire d'abord) |
| `POST /leads/{lead}/activities`, `POST /opportunities/{opportunity}/activities` | `crm.activity.manage` | ajouter |
| `POST /activities/{activity}/complete`, `DELETE /activities/{activity}` | `crm.activity.manage` | terminer, supprimer |

Erreurs : 404 pour un enregistrement absent de l'organisation courante, 409 pour un dossier clos, 422 pour une règle métier non respectée, toutes au format RFC 9457.

## Contrat public et événements

`Afree\Crm\Contracts\OpportunityDirectory` (`exists`, `lookup`) donne au module Ventes une vue en lecture seule d'une opportunité (`OpportunitySummary`, avec son montant en `Money`), sans exposer le modèle.

Événements écrits dans l'outbox dans la transaction de la donnée :

| Événement | Charge utile |
|---|---|
| `crm.lead_created.v1` | `lead_id`, `name`, `source` |
| `crm.lead_converted.v1` | `lead_id`, `partner_id`, `opportunity_id` |
| `crm.lead_disqualified.v1` | `lead_id`, `reason` |
| `crm.opportunity_created.v1` | `opportunity_id`, `title`, `partner_id`, `stage`, `amount`, `currency` |
| `crm.opportunity_stage_changed.v1` | `opportunity_id`, `from_stage`, `to_stage`, `probability` |
| `crm.opportunity_won.v1` | `opportunity_id`, `partner_id`, `title`, `amount`, `currency` |
| `crm.opportunity_lost.v1` | `opportunity_id`, `reason` |

`crm.opportunity_won.v1` est le point d'entrée prévu pour que `afree_sales` prépare un devis.

## Données

| Table | Contenu |
|---|---|
| `afreecrm_lead` | prospects ; `partner_id` référence un client de Partenaires (UUID vérifié par contrat, sans clé étrangère) |
| `afreecrm_opportunity` | opportunités ; `lead_id` (clé étrangère interne), `partner_id` (UUID vérifié par contrat), `amount numeric(14,2)`, `currency` |
| `afreecrm_activity` | activités ; `lead_id` ou `opportunity_id` (clés étrangères internes) |

Chaque table porte `organization_id` et l'isolation par organisation est automatique (`BelongsToOrganization`).

## Activation

```bash
docker compose exec app php artisan afree:modules:activate afree_partners
docker compose exec app php artisan afree:modules:activate afree_crm
```

Attribuez ensuite les permissions `crm.*` aux rôles concernés ; le CRM apparaît dans le tableau de bord sous `/crm`.

## Tests

```bash
php artisan test --filter=Crm
```

`CrmLeadApiTest`, `CrmOpportunityApiTest`, `CrmContractEventsTest` et `CrmWebInterfaceTest` couvrent les règles métier, les permissions, l'isolation par organisation, les événements (`EventPublisherFake`), le contrat public et les écrans web. `ModuleApiContractTest` vérifie que les routes correspondent à `docs/openapi.yaml`.
