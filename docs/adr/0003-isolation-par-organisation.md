# 0003 — Isolation des données par organisation

- Statut : Acceptée
- Date : 2026-12-02

## Contexte

Le MVP installe une organisation par déploiement, mais toutes les tables métier portent `organization_id` pour préparer le multi-organisation. Une fuite entre organisations serait l'incident le plus grave possible pour un ERP. L'isolation ne peut donc pas reposer sur la discipline de chaque développeur de module.

## Décision

1. **Source de vérité** : l'organisation courante vient de l'utilisateur authentifié (`HasOrganization`), jamais d'un en-tête, d'un paramètre ou du corps de la requête. Le middleware `afree.organization`, appliqué automatiquement aux routes de tous les modules, la place dans `OrganizationContext`.
2. **Repli mono-organisation** : tant que le MVP n'a qu'une organisation, une installation qui n'en compte **exactement qu'une** l'utilise pour les requêtes non authentifiées. Ce repli se désactive avec `AFREE_SINGLE_ORGANIZATION_FALLBACK=false`. S'il y a plusieurs organisations, aucune n'est devinée.
3. **Propagation** : le contexte est stocké dans le `Context` de Laravel. Il apparaît dans les journaux et voyage avec les jobs en file. `runAs()` change temporairement d'organisation et restaure la précédente, même en cas d'exception.
4. **Modèles** : le trait `BelongsToOrganization` ajoute un scope global sur `organization_id`, remplit la colonne à la création, refuse d'écrire pour une autre organisation et interdit de déplacer un enregistrement (`CrossOrganizationWrite`, 403).
5. **Échec fermé** : sans organisation, toute requête sur un modèle isolé lève `MissingOrganizationContext` (403 `organization-required`). « Pas d'organisation » ne veut jamais dire « toutes les organisations ». Traverser les organisations exige un `withoutGlobalScope(OrganizationScope::class)` explicite, repérable en revue.

## Options écartées

- **Filtrer à la main dans chaque requête** : un seul oubli suffit à provoquer une fuite.
- **Base ou schéma par organisation** : explicitement hors MVP dans le cahier des charges.
- **Row Level Security PostgreSQL seule** : c'est une très bonne seconde barrière, mais elle impose de positionner une variable de session sur chaque connexion du pool, et elle n'existe pas sous SQLite (tests locaux). Elle pourra être ajoutée **en plus** du scope applicatif.

## Conséquences

- Les requêtes `DB::table()` contournent Eloquent et doivent filtrer elles-mêmes sur `OrganizationContext::require()`. Ce point est à vérifier en revue de code.
- Les commandes et jobs de maintenance doivent appeler `runAs()` ou désactiver explicitement le scope.
- Tests : `OrganizationContextTest`, `OrganizationIsolationTest` et `IdentityUserTest`.
