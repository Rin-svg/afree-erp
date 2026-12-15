# Module Organisation (`afree_org`)

Gestion du profil d'entreprise, des sites, des départements, des équipes et de l'administration des comptes.

## Contrats publics

- `Afree\Org\Contracts\OrgStructureQuery` : lecture seule des sites et départements actifs pour les modules consommateurs (`afree_hr`, `afree_reporting`).

## API (`/api/v1/org`)

- `GET /health`
- `GET|POST /sites`, `PATCH /sites/{siteId}`
- `GET|POST /departments`, `PATCH /departments/{departmentId}`
- `GET|POST /teams`, `PATCH /teams/{teamId}`
- `GET|PUT /profile`
