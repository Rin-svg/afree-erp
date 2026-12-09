# afree_partners

Référentiel commun des **clients et fournisseurs** d'Afree-ERP : partenaires, contacts, adresses et import. Les modules CRM, Ventes, Achats et Facturation s'appuient sur lui, uniquement via son contrat public.

## Ce que le module contient

| Élément | Où le trouver | État |
|---|---|---|
| Manifeste : permissions, section de menu, événements publiés | `module.json` | fait |
| Table des partenaires, préfixée `afreepartners_` et réversible | `migrations/` | fait |
| Provider et route de santé | `src/PartnersServiceProvider.php`, `routes/api.php` | fait |
| Cas d'usage et API des partenaires | `src/Application/`, `src/Http/` | fait |
| Contacts et adresses | `src/` et `migrations/` | fait |
| Contrat public et événements | `src/Contracts/` | fait |
| Import de partenaires et contrat d'API | `src/Application/ImportPartners.php`, `docs/openapi.yaml` | fait |

## API

Toutes les routes vivent sous `/api/v1/partners` et demandent un jeton Sanctum.

| Méthode et chemin | Permission | Rôle |
|---|---|---|
| `GET /` | `partners.partner.read` | lister (filtres `status`, `q`, `is_customer`, `is_supplier`, `per_page`) |
| `POST /` | `partners.partner.create` | créer (client et/ou fournisseur) |
| `POST /import` | `partners.partner.import` | importer un CSV |
| `GET /{partner}` | `partners.partner.read` | consulter |
| `PATCH /{partner}` | `partners.partner.update` | modifier (refusé si archivé) |
| `POST /{partner}/archive` | `partners.partner.archive` | archiver (idempotent) |

## Import CSV

Première ligne : en-tête avec au moins la colonne `name` (insensible à la casse). Colonnes reconnues : `is_customer`, `is_supplier`, `email`, `phone`, `tax_number`. Les booléens acceptent `vrai/faux`, `oui/non`, `1/0`… Chaque ligne est créée ou refusée avec son numéro et la raison (jamais de silence) ; un nom déjà présent, dans la base ou plus haut dans le fichier, est refusé comme doublon. Au-delà de 1000 lignes, le fichier entier est refusé.

## Événements publiés

`partners.partner_created.v1`, `partners.partner_updated.v1`, `partners.partner_archived.v1` sont écrits dans l'outbox dans la même transaction que la donnée. Le contrat `Afree\Partners\Contracts\PartnerDirectory` (`exists`, `lookup`) donne une vue en lecture seule, sans jamais exposer le modèle.

## Données

Un partenaire peut être client, fournisseur ou les deux. Il est archivé, jamais supprimé.

| Colonne | Rôle |
|---|---|
| `id` | identifiant UUID |
| `organization_id` | organisation propriétaire |
| `name` | nom du partenaire |
| `is_customer`, `is_supplier` | rôles du partenaire |
| `email`, `phone`, `tax_number` | coordonnées et numéro fiscal, facultatifs |
| `status` | `active` ou `archived` |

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