# Module Organisation (`afree_org`)

Gestion du profil d'entreprise, des sites, des départements, des équipes et
de l'administration des comptes.

## Contrats publics

- `Afree\Org\Contracts\OrgStructureQuery` : lecture seule des sites et
  départements actifs pour les modules consommateurs (`afree_hr`, `afree_reporting`).

## Permissions

| Code | Rôle |
|---|---|
| `org.site.read` | Consulter les sites |
| `org.site.manage` | Gérer les sites |
| `org.department.read` | Consulter les départements |
| `org.department.manage` | Gérer les départements |
| `org.team.read` | Consulter les équipes |
| `org.team.manage` | Gérer les équipes et leurs membres |
| `org.profile.manage` | Gérer le profil d'entreprise |
| `org.account.manage` | Administrer les comptes utilisateurs |

## Interface web (`/org`)

- `/org` : vue d'ensemble des sections autorisées.
- `/org/profile` : profil d'entreprise (raison sociale, identifiants légaux, coordonnées).
- `/org/sites` : liste, recherche, création et modification des sites.
- `/org/departments` : liste, recherche, création et modification des départements.
- `/org/teams` : liste, création, modification et gestion des membres des équipes.
- `/org/accounts` : création et modification des comptes, attribution des rôles,
  désactivation et réinitialisation de la double authentification.

Les écrans des comptes passent par le contrat public du socle
`Afree\Base\Contracts\Identity\AccountAdministration`, qui conserve les
garde-fous administrateur et l'audit.

## API (`/api/v1/org`)

- `GET /health`
- `GET|POST /sites`, `PATCH /sites/{siteId}`
- `GET|POST /departments`, `PATCH /departments/{departmentId}`
- `GET|POST /teams`, `PATCH /teams/{teamId}`
- `GET|POST /teams/{teamId}/members`, `DELETE /teams/{teamId}/members/{memberId}`
- `GET|PUT /profile`

## Tests

```bash
vendor/bin/phpunit --filter 'OrgApiTest|OrgWebInterfaceTest|OrgAccountsAdministrationTest'
```
