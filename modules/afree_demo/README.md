# afree_demo

Module de démonstration du contrat Afree-ERP v0.1.0. Il vérifie la découverte par `module.json`, le chargement du service provider, l'activation des routes et l'exécution des migrations préfixées.

Après démarrage de l'application et migration du socle :

```bash
php artisan afree:modules:validate
php artisan afree:modules:discover
php artisan afree:modules:install afree_demo
php artisan afree:modules:activate afree_demo
```

Le module actif expose `GET /api/v1/demo/health`. Sa migration crée `demo_probe`; `afree:modules:update` exécute ses migrations en attente. Désactiver le module conserve son schéma et ses données.
