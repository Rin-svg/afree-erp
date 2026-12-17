# afree_hr

Module 9 d'Afree-ERP : **ressources humaines**. Il gère les dossiers complets des employés (profil, santé, famille, enfants, compte utilisateur lié), les congés (types, demandes, validation, soldes) et les présences. La paie n'est pas couverte.

## Ce que le module contient

| Élément | Où le trouver |
|---|---|
| Manifeste : permissions, menu, événements publiés | `module.json` |
| Tables `hr_employees`, `hr_employee_children`, `hr_leave_types`, `hr_leave_requests`, `hr_attendances` | `migrations/` |
| Règles de gestion | `src/Application/`, `src/Domain/` |
| Événements publics | `src/Contracts/Events/` |
| API et écrans de consultation | `routes/`, `src/Http/`, `resources/` |
| Contrat d'API | `docs/openapi.yaml` |

## Dépendances

- Obligatoire : `afree_base` (comptes utilisateurs et rôles).
- Facultative : `afree_org` (départements). Quand `afree_org` est actif, le formulaire propose les départements actifs (`department_id`), l'API les valide et la fiche affiche leur nom. Sinon, le département reste saisi en texte libre (`department`).

## Règles de gestion

**Employés**
- Le matricule est unique dans l'organisation (il est enregistré en majuscules).
- Un employé sorti garde son dossier (historique) mais ne peut plus être modifié (409).
- À la sortie, ses demandes de congé encore en attente qui commencent après la date de sortie sont annulées.
- Un compte utilisateur peut être lié à l'employé (`user_id`), seulement dans la même organisation. La fiche affiche alors son nom, son e-mail, son état, son MFA, ses rôles, sa dernière connexion et sa langue.
- Les informations personnelles et de santé sont facultatives. Les enfants sont stockés dans `hr_employee_children`.
- Un employé sorti ne peut plus recevoir de modification ni d'enfant.

**Congés**
- Les jours sont comptés en **jours ouvrés** (lundi au vendredi). Les jours fériés ne sont pas encore gérés.
- Une demande ne peut pas couvrir deux années, ni commencer avant l'embauche.
- Pas de chevauchement avec une autre demande en attente ou validée de l'employé (409).
- Pour un type plafonné (`annual_allowance`), le solde de l'année = droit − jours validés − jours en attente ; une demande qui le dépasse est refusée (409).
- Un responsable ne peut pas valider ou refuser sa propre demande (409).
- Seule une demande en attente peut être validée, refusée ou annulée.

**Présences**
- Une ligne par employé et par jour ; une nouvelle saisie remplace la précédente.
- Pas de saisie dans le futur, ni en dehors de la période d'emploi.
- Une absence n'a pas d'heures ; l'heure de départ doit être après l'heure d'arrivée.
- Le récapitulatif mensuel donne les jours ouvrés, présences, absences, jours de congé validés, jours non saisis et heures travaillées.

## Organisation des congés et des présences

- `src/Application/Leaves/` : `ManageLeaveTypes`, `SubmitLeaveRequest`, `DecideLeaveRequest`, `CancelLeaveRequest`, `LeaveBalance` et `SearchLeaveRequests`.
- `src/Application/Attendance/` : `AttendanceRegister`, `AttendanceSummary` et `SearchAttendances`.
- `src/Domain/` : statuts, erreurs métier et calcul des jours ouvrés (`WorkingDays`).
- `src/Http/` : contrôleurs de l'API ; `src/Http/Web/` : écrans de consultation.

## Événements publiés

| Événement | Contenu |
|---|---|
| `hr.employee_created.v1` | `employee_id`, `matricule`, `full_name`, `job_title`, `department`, `hired_on`, `contract_type` |
| `hr.employee_updated.v1` | `employee_id`, `changed_fields` |
| `hr.employee_terminated.v1` | `employee_id`, `terminated_on`, `reason` |
| `hr.leave_approved.v1` | `leave_request_id`, `employee_id`, `leave_type`, `start_date`, `end_date`, `days` |

`hr.employee_created.v1` contient les champs attendus par le module 10 (reporting) pour l'effectif : `employee_id`, `department`, `hired_on`.

## API

Toutes les routes sont sous `/api/v1/hr` et demandent un jeton Sanctum, sauf `/health`.

| Méthode et chemin | Permission |
|---|---|
| `GET /employees`, `GET /employees/{employee}` | `hr.employee.read` |
| `POST /employees` | `hr.employee.create` |
| `PATCH /employees/{employee}` | `hr.employee.update` |
| `POST /employees/{employee}/terminate` | `hr.employee.terminate` |
| `GET /employees/{employee}/children` | `hr.employee.read` |
| `POST /employees/{employee}/children`, `PATCH` et `DELETE /employees/{employee}/children/{child}` | `hr.employee.update` |
| `GET /employees/{employee}/leave-balances?year=` | `hr.leave.read` |
| `GET /employees/{employee}/attendance-summary?month=AAAA-MM` | `hr.attendance.read` |
| `GET /leave-types` | `hr.leave.read` |
| `POST /leave-types`, `PATCH /leave-types/{leaveType}` | `hr.leave_type.manage` |
| `GET /leave-requests`, `GET /leave-requests/{leaveRequest}` | `hr.leave.read` |
| `POST /leave-requests`, `POST /leave-requests/{leaveRequest}/cancel` | `hr.leave.request` |
| `POST /leave-requests/{leaveRequest}/approve`, `…/reject` | `hr.leave.approve` |
| `GET /attendances` | `hr.attendance.read` |
| `POST /attendances` | `hr.attendance.manage` |

Chaque écriture est enregistrée dans le journal d'audit.

## Écrans web

- `/hr` : liste des employés avec recherche et filtre de statut (`hr.employee.read`).
- `/hr/employees/create` : création d'un employé (`hr.employee.create`).
- `/hr/employees/{employee}` : fiche de l'employé avec onglets `Informations générales`, `Santé`, `Famille` (ajout et retrait d'enfants), `Compte utilisateur`, `Congés` (`hr.leave.read`) et `Présences` (`hr.attendance.read`).
- `/hr/employees/{employee}/edit` : modification d'un employé actif (`hr.employee.update`).
- `/hr/leave-types` : types de congé ; création et modification (`hr.leave_type.manage`).
- `/hr/leave-requests` : demandes de congé avec filtres, validation, refus et annulation (`hr.leave.read`, `hr.leave.approve`, `hr.leave.request`).
- `/hr/leave-requests/create` : nouvelle demande de congé (`hr.leave.request`).
- `/hr/attendances` : présences avec filtres par employé et période, saisie journalière (`hr.attendance.read`, `hr.attendance.manage`).

La sortie d'un employé se fait depuis sa fiche (`hr.employee.terminate`). Textes dans `resources/lang/fr` et `resources/lang/en` (clés `hr::ui.*`).

## Tests

Les tests utilisent des employés et des congés **fictifs** créés dans la base de test.

```bash
php artisan test --filter=Hr
```
