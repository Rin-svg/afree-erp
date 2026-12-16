# Changelog

## 0.1.0

- Squelette initial du module `afree_org`, sites, départements, équipes,
  profil d'entreprise et contrat `OrgStructureQuery`.
- API des membres d'équipe (`/teams/{teamId}/members`) avec OpenAPI à jour.
- Validation des rattachements par organisation (site, département parent,
  responsable et membres d'équipe).
- Écrans web `/org` : vue d'ensemble, profil d'entreprise, sites,
  départements, équipes et membres.
- Administration des comptes `/org/accounts` : création, modification,
  désactivation, rôles et réinitialisation de la double authentification,
  via le contrat public `AccountAdministration` du socle.
- Traductions françaises et anglaises, feuille de style `public/css/org.css`.
- Menu Organisation déclaré dans `module.json` avec les routes web nommées.
- Tests API, interface web et administration des comptes.
