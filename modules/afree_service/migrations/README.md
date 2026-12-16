# Interventions migrations

Les tables utilisent le préfixe `afreeservice_`, portent toutes `organization_id` et sont créées par des migrations réversibles :

- `afreeservice_intervention` : planification, affectation, statut, compte rendu et approbation du client ;
- `afreeservice_work_log` : travail effectué et durée ;
- `afreeservice_material` : pièces consignées lors de l'intervention.

Les UUID de partenaire et d'utilisateur ne sont pas des clés étrangères inter-modules.
