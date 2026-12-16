# Migrations du module Partenaires

Les migrations créent les tables préfixées `afreepartners_` et sont réversibles :

- `2026_12_06_000001_partners_create_partner_table.php` : `afreepartners_partner` ;
- `2026_12_07_000001_partners_create_contact_table.php` : `afreepartners_contact` ;
- `2026_12_07_000002_partners_create_address_table.php` : `afreepartners_address`.

Chaque table porte `organization_id`. Les clés étrangères restent internes au module.
