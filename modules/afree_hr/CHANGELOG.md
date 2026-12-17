# Changelog

Toutes les évolutions notables du module `afree_hr` sont consignées ici.

## [Non publié]

### Ajouté (profil employé complet)
- Onglets sur la fiche employé : informations générales, santé, famille, compte utilisateur, congés et présences.
- Champs de profil : naissance, genre, nationalité, adresse, situation familiale, conjoint.
- Champs de santé : groupe sanguin, allergies, maladies chroniques, handicap, notes médicales, assurance maladie, visite médicale, médecin et contact d'urgence.
- Enfants rattachés au dossier (`hr_employee_children`) : liste, ajout et retrait depuis la fiche, API CRUD dédiée.
- Onglet compte utilisateur : nom, e-mail, état actif, MFA, rôles, dernière connexion, langue, date de création et photo.
- Lien avec `afree_org` (dépendance facultative) : liste et validation des départements, affichage du nom du département.
- Formulaires de création et de modification enrichis (sections professionnelle, personnelle, famille, santé, compte).
- Nouvelles traductions françaises et anglaises, contrat OpenAPI et tests.

### Modifié
- Réécriture des parties 3 (congés) et 4 (présences) : nouveaux cas d'usage `ManageLeaveTypes`, `SubmitLeaveRequest`, `DecideLeaveRequest`, `CancelLeaveRequest`, `LeaveBalance`, `SearchLeaveRequests`, `AttendanceRegister`, `AttendanceSummary` et `SearchAttendances`.
- L'API, les règles de gestion et les événements publics restent inchangés.

### Ajouté
- Squelette du module et enregistrement comme paquet Composer local.
- Manifeste : permissions `hr.*`, section de menu et événements publiés.
- Tables des employés, des types de congé, des demandes de congé et des présences.
- Dossiers des employés : création, modification, sortie, liste avec recherche ; matricule unique.
- Types de congé avec droit annuel.
- Demandes de congé : calcul des jours ouvrés, chevauchements, solde, validation, refus et annulation.
- Soldes de congés par année.
- Présences journalières et récapitulatif mensuel.
- Événements `hr.employee_created.v1`, `hr.employee_updated.v1`, `hr.employee_terminated.v1` et `hr.leave_approved.v1`.
- API sous `/api/v1/hr` et contrat OpenAPI.
- Écrans web de consultation `/hr`.
- Écrans web de gestion des employés : création, modification et enregistrement de la sortie.
- Écrans web des types de congé : liste, création et modification.
- Écrans web des demandes de congé : liste filtrée, création, validation, refus et annulation.
- Écrans web des présences : liste filtrée et saisie journalière.
- Navigation entre les écrans RH et messages de confirmation.
- Journal d'audit sur chaque écriture.
- Tests.
