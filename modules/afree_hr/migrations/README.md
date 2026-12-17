# Migrations du module afree_hr

| Fichier | Table | Contenu |
|---|---|---|
| `2026_12_15_000001_hr_create_employees_table.php` | `hr_employees` | Dossiers des employés (matricule unique par organisation) |
| `2026_12_15_000002_hr_create_leave_types_table.php` | `hr_leave_types` | Types de congé et droit annuel |
| `2026_12_15_000003_hr_create_leave_requests_table.php` | `hr_leave_requests` | Demandes de congé et décisions |
| `2026_12_15_000004_hr_create_attendances_table.php` | `hr_attendances` | Présences et absences, une ligne par employé et par jour |
| `2026_12_16_000005_hr_add_employee_profile.php` | `hr_employees`, `hr_employee_children` | Profil complet (santé, famille) et enfants rattachés à un employé |

Toutes les migrations sont réversibles (`down` supprime la table ou les colonnes ajoutées).
