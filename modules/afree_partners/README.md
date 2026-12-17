# afree_partners

Référentiel commun des **clients et fournisseurs** d'Afree-ERP : partenaires, contacts, adresses et import. Les modules CRM, Ventes, Achats et Facturation s'appuient sur lui, uniquement via son contrat public.

## Ce que le module contient

| Élément | Où le trouver | État |
|---|---|---|
| Manifeste : permissions, section de menu, événements publiés | `module.json` | fait |
| Tables des partenaires, contacts et adresses, préfixées `afreepartners_` et réversibles | `migrations/` | fait |
| Provider et route de santé | `src/PartnersServiceProvider.php`, `routes/api.php` | fait |
| Cas d'usage et API des partenaires | `src/Application/`, `src/Http/` | fait |
| Contacts et adresses | `src/` et `migrations/` | fait |
| Contrat public et événements | `src/Contracts/` | fait |
| Import de partenaires et contrat d'API | `src/Application/ImportPartners.php`, `docs/openapi.yaml` | fait |
| Écrans web (liste, fiche, formulaires, import) | `routes/web.php`, `src/Http/Web/`, `resources/views/` | fait |

## Interface web

Les écrans vivent sous `/partners` (préfixe du module) et réutilisent le layout partagé et les mêmes cas d'usage que l'API. Le menu du tableau de bord pointe vers `/partners`.

| Méthode et chemin | Permission | Écran |
|---|---|---|
| `GET /` | `partners.partner.read` | liste, recherche `q` et filtres `status`, `is_customer`, `is_supplier` |
| `GET /create`, `POST /` | `partners.partner.create` | création |
| `GET /{partner}` | `partners.partner.read` | fiche, contacts et adresses (selon les permissions `partners.contact.*` et `partners.address.*`) |
| `GET /{partner}/edit`, `PATCH /{partner}` | `partners.partner.update` | modification (refusée si archivé) |
| `POST /{partner}/archive` | `partners.partner.archive` | archivage |
| `GET /import`, `POST /import` | `partners.partner.import` | import CSV avec rapport des lignes refusées |
| `POST /{partner}/contacts`, `GET/PATCH/DELETE /{partner}/contacts/{contact}…` | `partners.contact.manage` | ajout, modification et suppression des contacts |
| `POST /{partner}/addresses`, `GET/PATCH/DELETE /{partner}/addresses/{address}…` | `partners.address.manage` | ajout, modification et suppression des adresses |

Les textes affichés sont dans `resources/lang/fr` et `resources/lang/en` (clés `partners::ui.*`). Les deux langues doivent garder exactement les mêmes clés.

## API

Toutes les routes vivent sous `/api/v1/partners`. Elles demandent un jeton Sanctum, sauf `/health`.

### Partenaires

| Méthode et chemin | Permission | Rôle |
|---|---|---|
| `GET /` | `partners.partner.read` | lister (filtres `status`, `q`, `is_customer`, `is_supplier`, `per_page`) |
| `POST /` | `partners.partner.create` | créer (client et/ou fournisseur) |
| `POST /import` | `partners.partner.import` | importer un CSV |
| `GET /{partner}` | `partners.partner.read` | consulter |
| `PATCH /{partner}` | `partners.partner.update` | modifier (refusé si archivé) |
| `POST /{partner}/archive` | `partners.partner.archive` | archiver (idempotent) |

### Contacts

| Méthode et chemin | Permission | Rôle |
|---|---|---|
| `GET /{partner}/contacts` | `partners.contact.read` | lister (contact principal en premier) |
| `GET /{partner}/contacts/{contact}` | `partners.contact.read` | consulter |
| `POST /{partner}/contacts` | `partners.contact.manage` | ajouter (le premier devient principal) |
| `PATCH /{partner}/contacts/{contact}` | `partners.contact.manage` | modifier |
| `DELETE /{partner}/contacts/{contact}` | `partners.contact.manage` | supprimer (le plus ancien restant devient principal) |

### Adresses

| Méthode et chemin | Permission | Rôle |
|---|---|---|
| `GET /{partner}/addresses` | `partners.address.read` | lister (filtre `type`) |
| `GET /{partner}/addresses/{address}` | `partners.address.read` | consulter |
| `POST /{partner}/addresses` | `partners.address.manage` | ajouter (la première de chaque type devient par défaut) |
| `PATCH /{partner}/addresses/{address}` | `partners.address.manage` | modifier |
| `DELETE /{partner}/addresses/{address}` | `partners.address.manage` | supprimer (la plus ancienne du même type devient par défaut) |

Un partenaire archivé reste consultable, mais refuse toute modification, tout nouveau contact et toute nouvelle adresse (409).

## Import CSV

Première ligne : en-tête avec au moins la colonne `name` (insensible à la casse). Colonnes reconnues : `is_customer`, `is_supplier`, `email`, `phone`, `tax_number`. Les booléens acceptent `vrai/faux`, `oui/non`, `1/0`… Chaque ligne est créée ou refusée avec son numéro et la raison (jamais de silence) ; un nom déjà présent, dans la base ou plus haut dans le fichier, est refusé comme doublon. Au-delà de 1000 lignes, le fichier entier est refusé.

## Événements publiés

`partners.partner_created.v1`, `partners.partner_updated.v1`, `partners.partner_archived.v1` sont écrits dans l'outbox dans la même transaction que la donnée. Le contrat `Afree\Partners\Contracts\PartnerDirectory` (`exists`, `lookup`, `searchCustomers`, `searchSuppliers`) donne une vue en lecture seule, sans jamais exposer le modèle.

## Données

Un partenaire peut être client, fournisseur ou les deux. Il est archivé, jamais supprimé.

### Partenaires (`afreepartners_partner`)

| Colonne | Rôle |
|---|---|
| `id` | identifiant UUID |
| `organization_id` | organisation propriétaire |
| `name` | nom du partenaire |
| `is_customer`, `is_supplier` | rôles du partenaire |
| `email`, `phone`, `tax_number` | coordonnées et numéro fiscal, facultatifs |
| `status` | `active` ou `archived` |

### Contacts (`afreepartners_contact`)

| Colonne | Rôle |
|---|---|
| `id` | identifiant UUID |
| `organization_id` | organisation propriétaire |
| `partner_id` | partenaire du contact |
| `first_name`, `last_name` | nom du contact |
| `job_title` | fonction, facultative |
| `email`, `phone` | coordonnées, facultatives |
| `is_primary` | contact principal du partenaire |

### Adresses (`afreepartners_address`)

| Colonne | Rôle |
|---|---|
| `id` | identifiant UUID |
| `organization_id` | organisation propriétaire |
| `partner_id` | partenaire de l'adresse |
| `type` | `billing` ou `delivery` |
| `line1`, `line2` | lignes d'adresse |
| `city` | ville |
| `postal_code` | code postal, facultatif |
| `country` | pays ISO 3166-1 alpha-2 |
| `is_default` | adresse par défaut de son type |

## Utilisation

```bash
php artisan afree:modules:validate
php artisan afree:modules:install afree_partners
php artisan afree:modules:activate afree_partners
```

Désactiver le module (`afree:modules:deactivate afree_partners`) rend ses routes, menus et permissions inactifs, mais conserve son schéma et ses données.

## Règles à respecter

- Aucun autre module n'utilise les tables, modèles ou classes internes de celui-ci.
- Les références vers un partenaire se font par son UUID, jamais par une clé étrangère SQL.
- Toute table du module commence par `afreepartners_` et porte `organization_id`.
