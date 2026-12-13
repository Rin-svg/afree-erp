# Module de test de l’interface

Ce module vérifie le tableau de bord du socle, le chargement du layout partagé,
la navigation déclarée dans `module.json` et l’enregistrement des routes web
uniquement lorsque le module est actif.

Après avoir installé les dépendances Composer et démarré Docker Compose :

```bash
php artisan afree:modules:validate
php artisan afree:modules:activate afree_ui_test
```

Ouvrir ensuite `http://localhost:8080` pour le tableau de bord et
`http://localhost:8080/ui-test` pour l’écran du module. La route API de santé
est disponible sur `/api/v1/ui-test/health`. Désactiver le module masque sa
navigation et rend ses deux routes inaccessibles sans supprimer ses données.
