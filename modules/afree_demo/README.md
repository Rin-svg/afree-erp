# afree_demo

Module de référence du contrat Afree-ERP `afree/base` 1.0.0. Il sert d'exemple aux équipes de modules et vérifie, en CI, que le socle tient ses promesses.

## Ce qu'il montre

| Élément | Où le trouver |
|---|---|
| Manifeste complet : permissions, menus, événements publiés et consommés, OpenAPI | `module.json` |
| Migrations préfixées `demo_` et réversibles (le socle refuse toute table hors préfixe) | `migrations/` |
| Modèle isolé par organisation (`BelongsToOrganization`) | `src/Infrastructure/Probe.php` |
| Cas d'usage transactionnel : numéro sans trou, événement via l'outbox, audit | `src/Application/RecordProbe.php` |
| Contrôleur mince, validation et erreurs RFC 9457 | `src/Http/ProbeController.php` |
| Événement public versionné | `src/Contracts/Events/ProbeRecorded.php` |
| Listener déclaré dans le manifeste et idempotent | `src/Listeners/RecordProbeActivity.php` |
| Publication après commit vérifiée avec le faux du bus (`EventPublisherFake`) | `tests/Feature/DemoEventPublicationTest.php` |
| Contrat d'API | `docs/openapi.yaml` |

## Utilisation

Après le démarrage de l'application et la migration du socle :

```bash
php artisan afree:modules:validate
php artisan afree:modules:discover
php artisan afree:modules:install afree_demo
php artisan afree:modules:activate afree_demo
php artisan afree:tokens:issue admin@example.com "Essai" --ability=demo.probe.read --ability=demo.probe.create
```

Avec le jeton obtenu :

```bash
curl -H "Authorization: Bearer <jeton>" -H "Content-Type: application/json" \
     -d '{"status":"ready"}' http://localhost:8080/api/v1/demo/probes
curl -H "Authorization: Bearer <jeton>" http://localhost:8080/api/v1/demo/probes
```

`GET /api/v1/demo/health` répond sans authentification tant que le module est actif. Désactiver le module (`afree:modules:deactivate afree_demo`) rend ses routes, ses menus, ses permissions et ses listeners inactifs, mais conserve son schéma et ses données ; à la réactivation, la numérotation reprend où elle en était.
`afree:modules:update afree_demo` exécute les migrations en attente sans désactiver le module.
