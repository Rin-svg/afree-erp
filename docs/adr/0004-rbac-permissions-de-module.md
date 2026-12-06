# 0004 — RBAC fondé sur les permissions déclarées par les modules

- Statut : Acceptée
- Date : 2026-12-02

## Contexte

Le README impose des permissions nommées `module.ressource.action`, une exposition des permissions uniquement quand le module est actif, et une portée par organisation. Les dix équipes de modules doivent pouvoir déclarer leurs droits sans toucher au socle.

## Décision

1. **Déclaration** : chaque module liste ses permissions dans `module.json` (`permissions: [{code, label}]`). Le schéma vérifie la forme `segment.segment.segment`. Le validateur exige que le premier segment soit le nom court du module (`afree_sales` → `sales.`). Les codes sont donc uniques entre modules, et un module ne peut pas déclarer les droits d'un autre.
2. **Catalogue** : l'activation synchronise ces permissions dans `base_permissions`, dans la transaction d'installation. L'ensemble est **remplacé**, ce qui supprime les permissions retirées du manifeste. Le socle déclare `base.roles.manage`, `base.users.manage` et `base.audit.read`.
3. **Rôles** : `base_roles` appartient à une organisation. Un rôle accorde des permissions (`base_role_permissions`) ou est administrateur (`is_administrator`, toutes les permissions **enregistrées**). Les utilisateurs reçoivent des rôles (`base_user_roles`). `RoleManager` refuse les permissions inconnues et l'attribution d'un rôle d'une autre organisation. Chaque modification est auditée.
4. **Décision d'accès** (`RbacAuthorizer`) : une permission est accordée seulement si l'utilisateur est actif, si un rôle **de sa propre organisation** l'accorde, et si le module qui la déclare est **actif**. Tout le reste est refusé, y compris les codes inconnus.
5. **Intégration Laravel** : les codes de permission sont des abilities du `Gate`. Les modules utilisent donc `can:sales.order.confirm`, `Gate::allows()`, `$user->can()` ou `@can`. Les autres abilities et les policies ne sont pas affectées.

## Options écartées

- **Paquet tiers (spatie/laravel-permission)** : complet, mais sans notion de permission rattachée à l'état actif d'un module ni d'isolation par organisation de nos rôles. L'adapter coûterait autant que ce socle, et ajouterait une dépendance au contrat.
- **Super-administrateur qui contourne tout** : un rôle administrateur reste borné aux permissions enregistrées et aux modules actifs.

## Conséquences

- Les droits sont chargés une fois par requête ou par job (liaison *scoped*). `RoleManager` vide ce cache après chaque modification.
- La désactivation d'un module retire immédiatement l'effet de ses permissions, sans supprimer les attributions : elles reprennent effet à la réactivation.
- L'authentification API par jetons (Sanctum) est branchée : le guard `sanctum` est déclaré dans `config/auth.php`, les routes API utilisent `auth:sanctum` et `afree:tokens:issue` délivre des jetons à capacités limitées. Un jeton ne peut utiliser que les capacités reçues, et seulement celles que les rôles de son utilisateur accordent.
- Tests : `ManifestPermissionsTest`, `ModulePermissionsTest`, `RoleBasedAccessTest`, `ApiTokensTest` et `DemoModuleScenarioTest`.
