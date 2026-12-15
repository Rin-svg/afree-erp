# afree_service

Module de planification et de suivi des interventions chez les clients. Il s'appuie sur le contrat public `Afree\Partners\Contracts\PartnerDirectory` pour sélectionner et vérifier un client sans accéder aux tables internes de `afree_partners`.

## Parcours métier

1. Planifier une intervention pour un client actif, avec un intitulé, une date et un technicien de l'organisation.
2. Démarrer l'intervention ; seuls les statuts `planned → in_progress → completed` et l'annulation avant la clôture sont autorisés.
3. Enregistrer des lignes de travail (description et durée) ainsi que les pièces utilisées (libellé, quantité et unité).
4. Clôturer avec un compte rendu ; au moins une ligne de travail est obligatoire.
5. Enregistrer le nom de la personne ayant approuvé le travail et l'horodatage de cette approbation.

Les transitions, écritures métier, événements de l'outbox et entrées d'audit sont enregistrés de manière transactionnelle. Chaque intervention, ligne de travail et pièce est isolée par `organization_id`. Les références vers un client et un technicien sont des UUID sans clé étrangère entre modules.

Les pièces consignées constituent un relevé d'intervention : elles ne décrémentent pas encore le stock. La validation client enregistre un nom et un horodatage, pas une signature électronique. L'interface métier est accessible sur `/service/interventions` après activation et attribution des permissions `service.*`.

## Activation

Le paquet Composer local et son dépôt `path` sont déjà déclarés dans le monorepo. Après installation des dépendances :

```bash
php artisan afree:modules:validate
php artisan afree:modules:install afree_service
php artisan afree:modules:activate afree_service
```

Le module requiert `afree_base` et `afree_partners`. Pour les mises à jour ultérieures :

```bash
php artisan afree:modules:update afree_service
```

L'API expose actuellement `GET /api/v1/service/health`. Le parcours métier complet est disponible dans l'interface web ; son API REST pourra être ajoutée sans exposer les modèles internes.
