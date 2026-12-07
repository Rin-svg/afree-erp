# afree_partners

Référentiel commun des **clients et fournisseurs** d'Afree-ERP : partenaires, contacts, adresses et import. Les modules CRM, Ventes, Achats et Facturation s'appuient sur lui, uniquement via son contrat public.

## Ce que le module contient

| Élément | Où le trouver | État |
|---|---|---|
| Manifeste : permissions, section de menu, événements publiés | `module.json` | fait |
| Table des partenaires, préfixée `afreepartners_` et réversible | `migrations/` | fait |
| Provider et route de santé | `src/PartnersServiceProvider.php`, `routes/api.php` | fait |
| Cas d'usage et API des partenaires | `src/Application/`, `src/Http/` | à faire |
| Contacts et adresses | `src/` et `migrations/` | à faire |
| Contrat public et événements | `src/Contracts/` | à faire |
| Import de partenaires et contrat d'API | `docs/openapi.yaml` | à faire |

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