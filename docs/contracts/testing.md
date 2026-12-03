# Faux de contrats pour les tests de modules

Les faux de test du socle sont fournis dans `Afree\Base\Contracts\Testing`. Ils permettent de tester un cas d'usage isolément sans écrire dans l'outbox, envoyer de notification ou dépendre du stockage physique.

| Faux | Contrat remplacé | Usage |
|---|---|---|
| `EventPublisherFake` | `EventPublisher` | Enregistre les événements publiés et ne les expose qu'après le commit de la transaction. |
| `IdempotencyFake` | `Idempotency` | Exécute une seule fois chaque paire consommateur/message ; une exception laisse le message réessayable. |
| `AuditTrailFake` | `AuditTrail` | Conserve les actions, sujets, changements et métadonnées envoyés. |
| `NotificationSenderFake` | `NotificationSender` | Enregistre destinataire et notification au lieu de contacter un canal. |
| `ModuleSettingsFake` | `ModuleSettings` | Stocke les valeurs en mémoire, avec séparation par module et clé. |
| `ModuleStorageFake` | `ModuleStorage` | Stocke les contenus en mémoire avec séparation par organisation, module et chemin, et refuse les chemins invalides. |

Les faux qui ont besoin du conteneur exposent `install($this->app)` et remplacent le contrat correspondant pour le test courant :

```php
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Testing\EventPublisherFake;

$events = EventPublisherFake::install($this->app);

// Exécuter le cas d'usage, puis vérifier l'événement et son contenu.
$events->assertPublished(OrderConfirmed::class);
```

Les faux mémoire sont des doublures de contrats, pas des preuves du comportement des adaptateurs Laravel/PostgreSQL. Garder des tests d'intégration pour les transactions et migrations réelles, les verrous, l'isolation d'organisation, le relais de l'outbox et la livraison de notifications.
