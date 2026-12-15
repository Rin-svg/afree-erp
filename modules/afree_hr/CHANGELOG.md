# Changelog

Toutes les évolutions notables du module `afree_hr` sont consignées ici.

## [Non publié]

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
- Écrans web de gestion des congés : liste et filtre des demandes, nouvelle demande, validation, refus et annulation ; liste, création et modification des types de congé.
- Écran web des présences : liste filtrable par employé et période, saisie journalière.
- Journal d'audit sur chaque écriture.
- Tests.
