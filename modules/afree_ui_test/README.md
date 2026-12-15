# Module de test de l’interface

Ce module comprend un carnet de notes partagé par organisation. Les membres
peuvent ajouter et consulter les notes de leur équipe, puis supprimer leurs
propres notes. Les données restent cloisonnées par organisation.

Il sert aussi d’exemple de chargement du layout partagé, de navigation déclarée
dans `module.json` et de routes web disponibles uniquement lorsque le module
est actif.

Après avoir installé les dépendances Composer et démarré Docker Compose :

```bash
php artisan afree:modules:validate
php artisan afree:modules:activate afree_ui_test
```

Ouvrir ensuite `http://localhost:8080/ui-test` et ajouter une note dans le
formulaire. La route API de santé est disponible sur `/api/v1/ui-test/health`.
Après l’ajout de migrations sur une installation existante, exécuter
`php artisan afree:modules:update afree_ui_test`. Désactiver le module masque
sa navigation et rend ses routes inaccessibles sans supprimer ses données.
