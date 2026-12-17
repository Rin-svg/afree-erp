# Migrations du module CRM

Les migrations créent les tables préfixées `afreecrm_` et sont réversibles :

- `2026_12_15_000001_crm_create_lead_table.php` : `afreecrm_lead` ;
- `2026_12_15_000002_crm_create_opportunity_table.php` : `afreecrm_opportunity` ;
- `2026_12_15_000003_crm_create_activity_table.php` : `afreecrm_activity` ;
- `2026_12_17_000001_crm_add_owners.php` : responsables (`owner_user_id`) et utilisateur attribué des activités (`assigned_user_id`).

Chaque table porte `organization_id`. Les clés étrangères restent internes au module ; `partner_id` référence un client du module Partenaires par UUID, vérifié par le contrat `PartnerDirectory`, sans clé étrangère SQL.
