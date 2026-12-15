# Contrat de module Afree-ERP 1.0.0

**Statut :** version de référence stable  
**Paquet de référence :** `afree/base` 1.0.0  
**Vérifié le :** 15 décembre 2026

Les modules ciblent cette version dans leurs deux déclarations de dépendance :

```json
{
  "dependencies": {
    "required": {
      "afree_base": "^1.0"
    }
  }
}
```

```json
{
  "require": {
    "afree/base": "^1.0"
  }
}
```

Le numéro de version propre au module (`module.json.version` et `composer.json.version`) reste indépendant de la version du contrat. Le résolveur vérifie la contrainte `afree_base` contre la version installée du socle ; un module ciblant une version incompatible est refusé avant son installation ou son activation.

## Matrice de versions supportées

| Composant | Version supportée | Validation |
|---|---|---|
| PHP | 8.3.x, 8.4.x et 8.5.x (`>=8.3 <8.6`) | CI sur les trois versions |
| Laravel / Illuminate | 12.x (`^12.0`) | Contraintes Composer et CI |
| PostgreSQL | 16.x | CI et Compose local |
| Contrat des modules | `afree/base` 1.x (`^1.0`) | Schéma, module de référence et tests de compatibilité |

Cette matrice est volontairement limitée aux versions exercées par la CI. Elle ne constitue pas une promesse de compatibilité pour d'autres versions majeures de PHP, Laravel ou PostgreSQL.

À la date de vérification, Laravel 12 ne reçoit plus de correctifs fonctionnels et son support de sécurité se termine le **24 février 2027**. La migration vers Laravel 13 doit être planifiée avant cette échéance ; elle ne nécessitera un changement de version majeure du contrat module que si ses interfaces publiques deviennent incompatibles. Les politiques amont sont publiées sur [Laravel](https://laravel.com/docs/12.x/releases), [PHP](https://www.php.net/supported-versions.php) et [PostgreSQL](https://www.postgresql.org/support/versioning/).

## Surface contractuelle

- `module.json`, validé par `packages/afree-base/schemas/module.schema.json` ;
- `Afree\Base\Contracts\…`, seul espace de noms PHP partagé sur lequel les modules peuvent dépendre ;
- `Afree\Base\Contracts\Modules\ModuleServiceProvider`, points d'extension de cycle de vie, routes déclarées, permissions, menus, événements versionnés et liaisons de services du manifeste ;
- les règles d'isolation, de dépendances, de préfixes de tables et de compatibilité vérifiées par `afree:modules:validate`.

Le module [`afree_demo`](../../modules/afree_demo/README.md) est le test d'intégration de référence. Les tests de compatibilité et le contrôle de dépendances doivent réussir avant toute publication.

## Règles d'évolution

- Une correction sans changement de comportement contractuel incrémente le correctif (`1.0.x`).
- Une extension rétrocompatible incrémente la version mineure (`1.x.0`).
- Une suppression, un changement incompatible du schéma ou une rupture d'interface publique exige une nouvelle version majeure et une migration documentée.
- Les noms d'événements suffixés `.v1` et les routes `/api/v1/` ont leur propre versionnement ; ils ne changent pas implicitement avec la version Composer du socle.
- Les modules installés sur un socle 1.x doivent déclarer une contrainte satisfaisant `^1.0`. Le socle ne charge pas un module dont la contrainte ne correspond pas à la version disponible.

