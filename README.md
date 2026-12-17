# Afree-ERP

ERP open source modulaire pour les petites entreprises de négoce et de services. Le projet est conçu comme un **monolithe modulaire** : un seul déploiement Laravel, un socle partagé (`afree_base`) et des modules métier dont les frontières sont contrôlées.

> **État du projet :** le squelette initial est en place : hôte Laravel 12, registre et cycle de vie des modules, événements d'activation/désactivation après commit, vérification à la requête de l'état actif des routes, contrat JSON, contrôles PHPStan/Deptrac, CI et module de démonstration. L'environnement Docker Compose a été démarré et vérifié, et la CI GitHub est verte. Le socle transversal (étape 7) est en grande partie livré : organisations et isolation automatique, identité, RBAC, audit, corrélation des requêtes, erreurs RFC 9457, objet `Money`, outbox transactionnelle avec consommateurs idempotents et numérotation documentaire sans trou (voir [Socle transversal](#socle-transversal-disponible) et les [ADR](docs/adr/README.md)). Les fonctionnalités ERP métier restent à développer.

> **Licence :** MIT ; voir [`LICENSE`](LICENSE) pour les conditions de réutilisation, d'attribution et de garantie.

Le périmètre et les décisions de ce README sont synthétisés à partir du *cahier des charges technique Afree-ERP, version 1.0, 25 novembre 2026*. Les versions supportées du socle et le contrat de module de référence sont définis dans [`docs/contracts/module-contract-v1.0.0.md`](docs/contracts/module-contract-v1.0.0.md).

## Objectifs

Afree-ERP couvre le cycle commercial d'une petite entreprise :

`prospect → client → devis → commande → réservation de stock → livraison → facture → paiement → rapport`

Il couvre également les achats et réceptions fournisseurs, les stocks, les dossiers RH (hors paie), ainsi que l'administration de l'organisation.

### Périmètre MVP

- Une organisation par installation ; `organization_id` est prévu dans toutes les tables métier pour préparer une évolution multi-organisation. Les bases séparées par locataire ne font pas partie du MVP.
- Ventes, facturation client et fournisseur, paiements saisis manuellement, stock mono-entrepôt et API REST.
- Interface web commune accessible en français et en anglais, avec préférences de langue au niveau du compte et de l'organisation.
- Notifications dans l'application et par e-mail.
- Hors MVP : comptabilité générale, rapprochement bancaire, factures fournisseurs, paie, multi-entrepôts, lots/séries, application mobile et multi-devises.

## Architecture cible

```mermaid
flowchart TB
    Clients[Interface web / API REST] --> Host[Application Laravel]
    Host --> Base[afree_base : noyau, modules, identité, RBAC, organisations]
    Host --> Modules[Modules métier indépendants]
    Base --> DB[(PostgreSQL)]
    Modules --> DB
    Base --> Queue[Redis / files]
    Modules -->|contrats PHP et événements versionnés| Base
```

Le monolithe évite le coût opérationnel des microservices à ce stade ; les frontières internes strictes gardent la possibilité de faire évoluer ou extraire des domaines plus tard. Chaque module possède ses migrations, son préfixe de tables, ses permissions, ses routes et ses contrats publics.

### Socle technique prévu

| Domaine | Choix de référence |
|---|---|
| Langage | PHP 8.3 à 8.5 ; `declare(strict_types=1)` |
| Framework | Laravel 12 (`^12.0`), dépendances verrouillées dans `composer.lock` |
| Base de données | PostgreSQL 16.x |
| Dépôt et intégration | Monorepo GitHub, GitHub Actions |
| Authentification | Laravel Sanctum : sessions web et jetons d'API à capacités limitées |
| Autorisation | RBAC : permissions nommées `module.ressource.action` |
| Interface | Blade et Alpine.js recommandés |
| Environnement local | Docker Compose : PHP-FPM, Nginx, PostgreSQL, Redis et Mailpit ; commande `make up` |
| Tests et qualité | PHPUnit 11, PHPStan/Larastan (niveau 6 puis 8), Pint, Deptrac |
| Contrats API | Un `openapi.yaml` par module, validé par la CI |

La CI teste PHP 8.3, 8.4 et 8.5 avec PostgreSQL 16. `composer.lock` fixe les versions résolues ; toute mise à jour doit passer par les vérifications de qualité. Le contrat stable des modules est [`afree/base` 1.0.0](docs/contracts/module-contract-v1.0.0.md).

### Les onze modules métier

| Module | Responsabilité | Dépendances requises |
|---|---|---|
| `afree_org` | Profil d'entreprise, sites, départements, équipes et administration des comptes | `afree_base` |
| `afree_partners` | Référentiel commun clients/fournisseurs, contacts, adresses et import | `afree_base` |
| `afree_catalog` | Produits, services, catégories, unités, prix et taxes | `afree_base` |
| `afree_inventory` | Entrepôts, niveaux de stock, mouvements, inventaires et réservations | `afree_base`, `afree_catalog` |
| `afree_service` | Planification et suivi des interventions, travail effectué, pièces utilisées et validation client | `afree_base`, `afree_partners` |
| `afree_crm` | Prospects, opportunités, activités et pipeline | `afree_base`, `afree_partners` |
| `afree_sales` | Devis, commandes, livraisons et réservation de stock | `afree_base`, `afree_partners`, `afree_catalog` |
| `afree_purchase` | Commandes fournisseurs, approbations et réceptions | `afree_base`, `afree_partners`, `afree_catalog` |
| `afree_billing` | Commandes fournisseurs, factures clients et fournisseurs, réceptions et paiements liés aux factures | `afree_base`, `afree_partners`, `afree_catalog`, `afree_sales` |
| `afree_hr` | Dossiers employés, congés et présences ; pas de paie | `afree_base`, `afree_org` |
| `afree_reporting` | Tableaux de bord, rapports et règles de notification | `afree_base`, `afree_org` |

Le module `afree_sales` (devis, commandes clients, livraisons, réservation de stock) est livré ; son processus complet et un exemple concret sont décrits dans [`modules/afree_sales/docs/process.md`](modules/afree_sales/docs/process.md).

Des dépendances facultatives (par exemple `sales → inventory`) sont permises uniquement si le module consommateur fournit un repli explicite. `afree_reporting` consomme les événements des modules actifs, sans lire directement leurs tables.

Les fournisseurs des modules actifs enregistrent les services déclarés dans `services`, les listeners déclarés dans `events` et, en contexte console, les tâches déclarées dans `schedules`. Le `MenuCatalog` expose les entrées déclarées dans `menus` seulement pour les modules actifs, vérifie que leur route nommée existe et masque celles dont la permission n'est pas accordée. Les listeners et tâches revérifient l'état du module à l'exécution ; une désactivation les rend inertes même si un worker long-vivant les avait déjà chargés.

Le résolveur vérifie les contraintes SemVer des dépendances facultatives lorsqu'elles sont présentes, les place avant leur consommateur dans l'ordre de chargement, et ignore celles qui ne sont pas installées. L'ordre des modules indépendants est déterministe afin de rendre les validations et démarrages reproductibles.

Les chemins `routes.api`, `routes.web`, `migrations` et `openapi` du manifeste sont vérifiés dès la validation du manifeste puis utilisés par le socle pour charger les ressources déclarées. Ils doivent rester relatifs au dossier du module ; les traversées de répertoires, chemins absents et liens symboliques sont refusés. Les routes API sont préfixées par `/api/v1/<routes.prefix>` et protégées par le contrôle d'état actif du module.

## Priorité absolue : construire `afree_base`

Le socle est le point de départ et le contrat partagé par toutes les équipes. Une erreur de conception ici se propage à chaque module ; il faut donc stabiliser son contrat avant de paralléliser le travail métier. Le socle ne dépend d'aucun module métier.

### Ordre de réalisation du squelette

1. **Conventions et dépôt :** conventions de noms et de versions, structure des modules, CI minimale, Docker Compose, configuration et commandes `make`.
2. **Contrat de module :** schéma JSON de `module.json`, identifiants, préfixes de tables, capacités déclarées et compatibilité SemVer. Fournir un générateur et un module exemple avant d'exiger ces conventions des dix groupes.
3. **Découverte et validation :** découvrir les modules du monorepo sans exécuter leur code ; rejeter les manifestes invalides, identifiants ou préfixes dupliqués, chemins hors du dossier autorisé et versions incompatibles.
4. **Graphe de dépendances :** vérifier les dépendances requises et facultatives, détecter les cycles et calculer un ordre topologique déterministe pour le chargement et les migrations.
5. **Cycle de vie :** registre d'états (`discovered`, `installed`, `active`, `disabled`, `error`), commandes explicites d'installation, d'activation, de mise à jour et de désactivation. L'activation installe les dépendances requises dans l'ordre topologique ; refuser de désactiver un module encore requis et conserver ses données lors d'une désactivation.
6. **Chargement contrôlé :** providers enregistrés seulement pour les modules actifs ; routes, migrations, permissions, menus, paramètres, événements et tâches viennent des déclarations validées. Les erreurs d'activation doivent être visibles et auditables, jamais transformées en succès silencieux.
7. **Socle transversal :** identité, RBAC, contexte d'organisation, audit, corrélation des requêtes, erreurs `application/problem+json`, événements, files, notifications, paramètres, stockage et outils de test.
8. **Gel du contrat et intégration :** valider le socle avec un module de démonstration complet, publier ses faux de contrats, documenter les décisions en ADR puis annoncer une version du contrat que les modules peuvent cibler.

### Critères de sortie du socle

Avant le développement parallèle des modules, la CI doit démontrer qu'un module exemple :

- est découvert et validé à partir de son manifeste, puis activé dans l'ordre des dépendances ;
- expose sa route, sa permission et son entrée de menu uniquement lorsqu'il est actif ;
- exécute ses migrations réversibles avec un préfixe propre et sans toucher les tables d'un autre module ;
- publie un événement après validation de la transaction et peut être testé avec un faux du bus ;
- est désactivé sans perdre ses données et sans laisser ses routes ni ses listeners actifs ;
- échoue clairement si son manifeste est invalide, une dépendance manque, un cycle existe ou une migration échoue ;
- passe les tests du socle, le contrôle Deptrac et les vérifications de qualité de base.

**Ne pas commencer par les onze modules métier en parallèle.** Stabiliser d'abord le manifeste, les contrats communs et le cycle de vie du module ; les changements incompatibles passent ensuite par une RFC et une ADR.

Les routes enregistrées par un module utilisent un middleware qui revérifie son état dans le registre à chaque requête : une route reste donc inaccessible dès que le module est désactivé, même si le fournisseur de services avait déjà été chargé par un processus Laravel persistant. Après activation d'un module dans un processus déjà démarré, redémarrer les workers web afin que son fournisseur et ses routes soient chargés.

Si une migration échoue à l'activation, sa transaction (y compris les changements de schéma transactionnels) est annulée, le registre conserve l'état `error` et l'historique enregistre `installation_failed` avec la classe de l'exception. L'exception d'origine continue d'être remontée et aucun événement d'activation n'est publié.

Après l'exécution des migrations d'un module, le socle vérifie que chaque nouvelle table porte le `table_prefix` déclaré. Une table hors préfixe fait échouer et annuler l'installation.

## Règles d'architecture non négociables

- **Aucune dépendance du socle vers un module métier.**
- Un module n'accède jamais aux tables, modèles Eloquent ou classes internes d'un autre module ; aucune clé étrangère SQL entre modules. Les références inter-modules sont des UUID vérifiés par un contrat public.
- Les transactions et contrats synchrones inter-modules suivent l'[ADR 0005](docs/adr/0005-transactions-inter-modules.md) : une transaction écrit uniquement dans son module, les appels synchrones restent en lecture/validation, et les changements d'état passent par l'outbox avec une cohérence éventuelle explicite.
- Les consommateurs asynchrones sont idempotents ; les échecs ont des tentatives, une trace d'audit et une voie de reprise, sans perte silencieuse.
- Chaque module déclare ses dépendances et capacités dans `module.json`. Les dépendances facultatives ont un adaptateur de repli explicite.
- Les règles métier résident dans le domaine et les cas d'usage, pas dans les contrôleurs. Une transaction par cas d'usage ; les contrôleurs restent minces.
- Une organisation est isolée automatiquement sur chaque requête. Toute table métier porte `organization_id`.
- Les montants utilisent `numeric(14,2)` et un objet-valeur `Money`, jamais des flottants ; les quantités utilisent `numeric(14,3)`. Les documents conservent les instantanés historiques et ne sont pas supprimés.
- Les migrations sont préfixées, réversibles et immuables après fusion. Chaque table appartient à un seul module.
- Les API suivent `/api/v1/<module>/…`, JSON en `snake_case`, pagination stable et erreurs RFC 9457. Une rupture de contrat exige une nouvelle version.
- Les accès sont protégés par permission, authentification, portée d'organisation, validation d'entrée, limitation de débit et journalisation adaptée aux données sensibles.

### Questions à trancher par ADR avant leur implémentation

- ~~Garantir la livraison sans perte des événements entre le commit et la mise en file.~~ Accepté dans l'[ADR 0001](docs/adr/0001-outbox-transactionnelle.md) : outbox transactionnelle, livraison au moins une fois, reprises, file morte, rejeu et consommateurs idempotents.
- ~~Définir précisément la numérotation documentaire « sans trou » sous concurrence et en cas de rollback.~~ Accepté dans l'[ADR 0002](docs/adr/0002-numerotation-sans-trou.md) : verrou de ligne dans la transaction du document, vérifié sur PostgreSQL avec des processus concurrents.
- ~~Délimiter les contrats transactionnels inter-modules.~~ Accepté dans l'[ADR 0005](docs/adr/0005-transactions-inter-modules.md) : aucune atomicité SQL entre modules ; les processus multi-domaines sont durables, idempotents et compensables.
- Maintenir la matrice des versions supportées et préparer la migration de Laravel 12 avant la fin de son support de sécurité.

Les ADR [0003](docs/adr/0003-isolation-par-organisation.md) (isolation par organisation), [0004](docs/adr/0004-rbac-permissions-de-module.md) (RBAC) et [0005](docs/adr/0005-transactions-inter-modules.md) (transactions entre modules) sont acceptées. Les cinq décisions transversales principales sont désormais actives : outbox, numérotation, isolation, RBAC et cohérence inter-modules.

### Socle transversal disponible

Les modules n'utilisent que les contrats de `Afree\Base\Contracts\…` (contrôlé par Deptrac) :

| Besoin | Contrat | À retenir |
|---|---|---|
| Montants | `Money\Money` | Centimes entiers bornés à `numeric(14,2)`, chaînes décimales uniquement, arrondi explicite, répartition sans perte. |
| Organisation courante | `Organizations\OrganizationContext` | Vient de l'utilisateur authentifié ; `runAs()` pour les commandes et jobs. |
| Isolation des modèles | trait `Organizations\BelongsToOrganization` | Scope automatique, remplissage d'`organization_id`, échec fermé sans organisation. |
| Permissions | `module.json` → `permissions` | Codes `<module>.<ressource>.<action>`, utilisables avec `can:`, `Gate::allows()` ou `@can`. Effectives seulement si le module est actif. |
| Audit | `Audit\AuditTrail` | Écrit dans la transaction de l'appelant ; secrets masqués ; table en ajout seul (triggers). |
| Événements | `Events\EventPublisher`, `Events\EventEnvelope` | Publier dans la transaction ; relais `afree:outbox:relay` planifié chaque minute. |
| Abonnements | `module.json` → `events`, `Events\EventListener` | Déclarer `publishes` et `subscribes` ; le relais n'appelle que les listeners des modules actifs, y compris en console. |
| Idempotence | `Events\Idempotency` | `once(consommateur, messageId, callback)` dans chaque listener. |
| Tests d'événements | `Testing\EventPublisherFake` | `EventPublisherFake::install($this->app)` ; seuls les événements des transactions validées sont retenus. |
| Faux de contrats | `Contracts\Testing` | Faux en mémoire pour l'outbox, l'idempotence, l'audit, les notifications, les paramètres et le stockage ; détails dans [`docs/contracts/testing.md`](docs/contracts/testing.md). |
| Menus | `module.json` → `menus`, `Navigation\Navigation` | `GET /api/v1/base/menu` : entrées des modules actifs, filtrées par permission. |
| Jetons d'API | Sanctum, page « Jetons API » du compte | L'utilisateur peut créer, consulter et révoquer ses jetons ; les permissions restent limitées à ses droits. Expiration par défaut : 90 jours, maximum configurable : 365 jours. |
| Connexion web | `Afree\Base\Identity\User` et guard Laravel `web` | Comptes stockés dans `base_users`, mot de passe haché, session régénérée à la connexion, comptes inactifs refusés et tentatives limitées à 5 par minute. Les écrans web métier exigent une session authentifiée. |
| Migrations | `module.json` → `table_prefix` | Toute requête hors préfixe (création, modification, écriture, clé étrangère vers un autre module) est refusée et annulée. |
| Contrat d'API | `module.json` → `openapi` | Les routes du module et son `openapi.yaml` doivent correspondre exactement (vérifié par les tests). |

### Expérience commune

L'interface web partage une navigation responsive, un fil d'Ariane, un lien d'accès direct au contenu, des styles de formulaires cohérents et des états de focus visibles. Les libellés du socle et des menus intégrés sont disponibles en français et en anglais ; les vues Blade doivent utiliser les fichiers `lang/fr` et `lang/en` au lieu d'ajouter des textes d'interface en dur.

La langue est choisie dans cet ordre : choix temporaire de la session, préférence enregistrée sur le compte, langue par défaut de l'organisation, puis `APP_LOCALE`. Les membres peuvent modifier leur nom d'affichage et leur préférence dans **Mon compte → Profil et préférences**. Les administrateurs disposant de `base.organization.manage` peuvent régler le nom, la raison sociale, la devise, la langue par défaut et le fuseau horaire de leur organisation ; ces changements sont soumis à la MFA et consignés dans le journal d'audit.

Les nouveaux menus de modules peuvent fournir leur traduction dans `lang/fr/modules.php` et `lang/en/modules.php`, en utilisant comme clé l'identifiant déclaré dans `module.json`. Les permissions du socle et des modules doivent avoir des libellés dans les deux fichiers `lang/*/ui.php` pour rester compréhensibles dans l'administration des rôles.
| Navigation | `Navigation\MenuCatalog` | Entrées de menu des seuls modules actifs, permission contrôlée et route nommée vérifiée. |
| Notifications | `Notifications\NotificationSender` | Envoi par le dispatcher Laravel ; la notification choisit ses canaux. |
| Paramètres | `Settings\ModuleSettings` | Valeurs JSON persistantes, séparées par organisation, module et clé. |
| Fichiers | `Storage\ModuleStorage` | Disque privé local, chemins isolés par organisation et module, traversal refusé. |
| Numérotation | `Numbering\DocumentNumberer` | À appeler dans la transaction qui enregistre le document, le plus tard possible. |
| Erreurs API | `Http\ProvidesProblemDetails` | Les exceptions métier décrivent leur document `application/problem+json`. |
| Corrélation | `Observability\CorrelationContext` | En-tête `X-Correlation-Id`, propagé aux journaux, jobs, audit et événements. |

Le module [`afree_demo`](modules/afree_demo/README.md) est l'exemple de référence : il utilise chacun de ces contrats dans un même cas d'usage.

Le relais de l'outbox nécessite le planificateur Laravel. Docker Compose le lance dans le service `scheduler` (`schedule:work`), à côté du service `queue` (`queue:work`). En dehors de Docker, utiliser `php artisan schedule:work` ou une tâche cron `schedule:run`.

Le compte initial est créé par l'administrateur, sans identifiants de démonstration ni inscription publique. Après les migrations, exécuter `php artisan afree:users:create` : l'assistant crée l'organisation si nécessaire et le compte dans la base, demande le mot de passe sans l'afficher et refuse les mots de passe de moins de 12 caractères. Accéder ensuite à `http://localhost:8080/login`.

Le socle d'authentification et d'autorisation ainsi que les écarts de préparation à la production sont détaillés dans le [cadrage de sécurité du socle](docs/security/production-baseline.md). Ce cadrage conclut que la gestion du cycle de vie des comptes et des jetons, la récupération d'accès et l'exploitation de production doivent être complétées avant d'utiliser des données réelles.

## Structure du dépôt

Le dépôt contient déjà l'hôte Laravel et le premier paquet local ; les neuf autres modules et les sous-systèmes métier seront ajoutés par étapes :

```text
.
├── .github/                 # workflows, CODEOWNERS, modèles d'issues et de PR
├── app/                     # application Laravel hôte, aussi mince que possible
├── packages/
│   └── afree-base/          # découverte, validation, dépendances et cycle de vie
├── modules/
│   ├── afree_demo/          # module de référence activable
│   ├── afree_org/           # modules disponibles
│   ├── afree_partners/
│   ├── afree_catalog/
│   ├── afree_inventory/
│   ├── afree_service/       # interventions et prestations de service
│   ├── afree_crm/
│   ├── afree_sales/
│   ├── afree_purchase/
│   ├── afree_billing/
│   ├── afree_hr/
│   └── afree_reporting/     # à développer
├── tests/
│   ├── Architecture/
│   ├── Integration/
│   └── EndToEnd/
├── docker/
├── docs/
│   ├── adr/
│   ├── architecture/
│   ├── contracts/
│   ├── security/
│   └── student-guide/
├── docker-compose.yml
├── composer.json             # dépôts Composer locaux de type path
├── Makefile
└── README.md
```

Structure type d'un module : `module.json`, `composer.json`, `README.md`, `CHANGELOG.md`, `src/Contracts/`, `src/Http/`, `src/Application/`, `src/Domain/`, `src/Infrastructure/`, `migrations/`, `routes/`, `docs/openapi.yaml` et `tests/{Unit,Feature,Integration,Contract}/`.

Pour créer un module conforme au contrat, lancez `php artisan afree:modules:make afree_inventory`. Le générateur prépare le manifeste, le provider, la route API de santé et le paquet Composer local. Ajoutez ensuite `modules/afree_inventory` comme dépôt Composer de type `path`, exigez `afree/inventory:0.1.0`, puis exécutez `composer update afree/inventory`. Après validation, `afree:modules:install` installe le module et ses dépendances sans l'activer, `afree:modules:activate` l'active, et `afree:modules:update` exécute les migrations en attente sans changer son état.

## Collaboration et qualité

- Monorepo public avec `main` protégée par un ruleset GitHub : seul le propriétaire (`Rin-svg`) peut pousser directement et contourner l'obligation de PR.
- Les collaborateurs proposent leurs changements sur une branche courte (`feat/<module>/<issue>-<slug>`, `fix/...` ou `docs/...`) et ouvrent une PR vers `main`. La fusion exige une approbation et la réussite du contrôle CI `quality`.
- La suppression de `main` et les mises à jour non fast-forward sont interdites. Les contrats, manifests et le socle doivent être examinés avec attention avant fusion.
- Conventional Commits ; code et symboles en anglais, documentation utilisateur en français.
- Les fichiers `CODEOWNERS` et les équipes GitHub seront configurés dès que les collaborateurs et leurs équipes seront confirmés ; aucun groupe fictif n'est présumé dans ce dépôt.

`make check` et GitHub Actions exécutent la validation Composer, la validation des manifests, PHPUnit, Pint, PHPStan/Larastan (niveau 6), Deptrac et l'audit Composer. La CI vérifie les migrations réversibles sur PostgreSQL, valide les spécifications OpenAPI avec Redocly, vérifie la correspondance des routes avec le contrat et détecte les secrets avec Gitleaks.

Les tests tournent sur SQLite en mémoire par défaut et sur PostgreSQL en CI. Les tests du groupe `concurrency` (verrous, `SKIP LOCKED`, numérotation par plusieurs processus) ne s'exécutent que sur PostgreSQL. Pour les lancer en local :

```bash
DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_DATABASE=afree_test DB_USERNAME=afree DB_PASSWORD=… php artisan test
``` Seuils de couverture visés : au moins 80 % sur Application et Domain, 70 % global.

### Tests de bout en bout

Le scénario de référence est : créer un client, définir un produit et son stock, enregistrer une commande en attente de réservation, confirmer la réservation par événement, livrer, générer une facture, enregistrer le paiement, produire le rapport et retrouver les opérations par identifiant de corrélation. Les variantes d'échec (stock insuffisant, répétition d'événement ou de paiement, permission refusée, autre organisation) vérifient les transactions locales, l'idempotence, les reprises et l'isolation.

## Feuille de route de référence

Le cahier des charges propose 16 semaines, soit 8 sprints de deux semaines ; les dates réelles restent à confirmer.

| Sprint | Résultat vérifiable |
|---|---|
| 1 | Environnement Docker, CI initiale, contrat et squelette du socle ; un module exemple s'active |
| 2 | Contrat de module stabilisé, RBAC, organisation, audit et événements de base |
| 3 | Contrats publiés, premières API et modules `org`, `partners`, `catalog` utilisables |
| 4 | Première intégration des modules de base et des premiers domaines métier |
| 5 | Contrats gelés ; vente, achat et facturation raccordés aux contrats réels |
| 6 | Reporting alimenté et tests inter-modules |
| 7 | Durcissement sécurité, documentation et MVP candidat ; scénario de bout en bout vert |
| 8 | Version 1.0.0, démonstration et rétrospective |

Ordre d'intégration cible : `afree_base` → `afree_org` → `afree_partners` et `afree_catalog` (en parallèle) → `afree_service`, `afree_hr` et `afree_inventory` → `afree_crm` → `afree_sales` → `afree_purchase` → `afree_billing` → `afree_reporting`.

## Direction UI/UX

[Dribbble](https://dribbble.com/) sera une **source d'inspiration visuelle** pour le design de l'interface : hiérarchie visuelle, composition des tableaux de bord, palettes, typographie, micro-interactions, animations et états de chargement. Les écrans Afree-ERP seront conçus spécifiquement pour les tâches réelles d'un ERP ; nous ne recopierons pas à l'identique une création, un visuel, une animation propriétaire ou les ressources d'un autre auteur.

Principes à appliquer lors de la conception et de l'implémentation :

- Concevoir un système cohérent (couleurs, typographie, espacements, icônes, composants et états) partagé par les modules, plutôt qu'une collection d'écrans disparates.
- Privilégier la lisibilité et l'efficacité : navigation prévisible, tableaux denses mais scannables, actions principales visibles, filtres clairs, formulaires avec erreurs explicites et confirmations pour les actions irréversibles.
- Réserver les animations courtes aux transitions et retours d'action qui aident à comprendre l'interface ; elles ne doivent ni ralentir les tâches métier ni masquer un changement d'état.
- Afficher un indicateur adapté au contexte : squelette pour le contenu en cours de chargement, indicateur local pour une action ponctuelle et écran de chargement uniquement lors d'une vraie transition globale. Prévoir aussi les états vides, erreurs, délais dépassés et nouvelle tentative ; ne jamais présenter un chargement comme une réussite.
- Garder chaque écran utilisable au clavier et sur petits écrans, avec contraste suffisant, libellés accessibles et respect de `prefers-reduced-motion`.
- Valider les choix avec les utilisateurs cibles (gestionnaire, commercial, acheteur, magasinier, comptable, RH) et des scénarios concrets avant de figer les composants partagés.

Les références Dribbble serviront à produire des planches d'inspiration et des propositions originales à valider avant intégration. Le socle UI devra ensuite fournir des composants réutilisables et documentés, afin que les équipes de modules respectent la même expérience.

## Démarrage local

Prérequis : PHP 8.3+ avec les extensions Laravel requises, Composer 2 et Docker Compose. Dans un terminal avec `make` :

```bash
make install
# Remplacer DB_PASSWORD dans .env par un mot de passe local non partagé.
make up
make activate-demo
docker compose exec app php artisan afree:modules:activate afree_demo
docker compose exec app php artisan afree:modules:activate afree_catalog
docker compose exec app php artisan afree:modules:activate afree_crm
docker compose exec app php artisan afree:modules:activate afree_partners
docker compose exec app php artisan afree:modules:activate afree_hr
docker compose exec app php artisan afree:modules:activate afree_reporting
docker compose exec app php artisan afree:modules:activate afree_service
docker compose exec app php artisan afree:modules:activate afree_inventory
docker compose exec app php artisan afree:modules:activate afree_ui_test
docker compose exec app php artisan afree:modules:activate afree_sales
docker compose exec app php artisan afree:modules:activate afree_billing
```

`make up` démarre `app` (PHP-FPM), `web` (Nginx), `db` (PostgreSQL), `redis`, `mailpit`, ainsi que `scheduler` (relais de l'outbox chaque minute) et `queue` (jobs en file). Seul `app` prépare la base ; `scheduler` et `queue` attendent qu'il soit sain.

Le démarrage du conteneur `app` attend que PostgreSQL et Redis soient disponibles, actualise les manifestes Laravel générés dans `bootstrap/cache`, exécute les migrations du socle et découvre les modules. Cette actualisation évite qu'un cache créé sur l'hôte (notamment sous Windows avec le montage du dépôt) référence des classes absentes de l'image. `composer setup` prépare les dépendances et la configuration locale, mais ne tente pas de migrer la base avant que PostgreSQL soit disponible. Redis est configuré sous le nom de service Docker `redis`.

Le lanceur et la navigation affichent les modules activés et autorisés pour l'utilisateur ; chaque module métier accède aux autres par leurs contrats publics, jamais par leurs tables. Pour voir les nouvelles cartes, son rôle doit inclure `crm.opportunity.read`, `hr.employee.read` et `reporting.dashboard.read`.

Après activation et attribution des permissions, le module **Partenaires** ouvre son interface de gestion complète sur `http://localhost:8080/partners` : clients/fournisseurs, contacts, adresses et import CSV. Le **CRM** est accessible sur `http://localhost:8080/crm` (pipeline, prospects, opportunités et activités ; voir [`modules/afree_crm/README.md`](modules/afree_crm/README.md)), les **Interventions** sur `http://localhost:8080/service/interventions`, les **Ressources humaines** sur `http://localhost:8080/hr` (employés, congés et présences) et le **Reporting** sur `http://localhost:8080/reporting`. Le **Catalogue** ouvre `http://localhost:8080/catalog` pour gérer produits, variantes, catégories, unités, TVA, prix, promotions et import CSV. Pour les stocks, seule la page de gestion des réservations est disponible sur `http://localhost:8080/inventory` ; l'aperçu générique « Stocks » a été retiré du tableau de bord en attendant une véritable interface métier.

Le tableau de bord du socle répond sur `http://localhost:8080`, Mailpit sur `http://localhost:8025` et le module de test expose son interface sur `http://localhost:8080/ui-test` après activation. Le module exemple expose `GET /api/v1/demo/health`. Pour vérifier le démarrage :

```bash
docker compose ps
curl http://localhost:8080
curl http://localhost:8080/ui-test
curl http://localhost:8080/api/v1/demo/health
```

Commandes qualité :

```bash
make check
make test
```

La désactivation du module (`docker compose exec app php artisan afree:modules:deactivate afree_demo`) conserve volontairement son schéma et ses données.

Pour exécuter les contrôles dans Docker, utilisez `make check-docker` : cette commande démarre un service de test et un PostgreSQL isolé (`afree_test`), sans accéder à la base applicative `afree`. Le service de test installe les outils de développement (PHPUnit, Pint, PHPStan, Deptrac) dans son propre volume `vendor-test`, puisque l'image de l'application ne contient que les dépendances de production ; le premier lancement les télécharge. `make check-migrations` utilise également cette base isolée et la réinitialise. Ne lancez pas `composer check` avec `docker compose exec app` : le service `app` est configuré pour la base locale de l'application.

### Validation Docker

L'environnement Compose (application PHP-FPM, Nginx, PostgreSQL, Redis et Mailpit) a été vérifié avec Docker Desktop sous Windows. PostgreSQL et Redis deviennent sains, les migrations s'exécutent au démarrage et le module de démonstration peut être activé et désactivé sans supprimer ses données. Après activation, `/up` et `GET /api/v1/demo/health` répondent `200`; lorsque le module est désactivé, sa route répond `404`, puis redevient disponible après réactivation.

La suite qualité exécutée dans le conteneur a réussi : 6 tests, 20 assertions, Pint, PHPStan et Deptrac. La CI GitHub `quality` a également réussi sur le dernier correctif Docker. Pour reproduire les contrôles du projet, utilisez `make check` (ou `composer check` dans un environnement Composer préparé).

## Références techniques consultées

Le cahier des charges reste la source des exigences fonctionnelles et des décisions du projet. Les références externes servent à vérifier les pratiques d'architecture et d'outillage ; elles ne remplacent pas les décisions d'ADR.

- [Laravel — Package Development](https://laravel.com/docs/packages) : service providers et ressources d'un paquet.
- [Laravel — Sanctum](https://laravel.com/docs/sanctum) : sessions et jetons d'API à capacités limitées.
- [Laravel — Events](https://laravel.com/docs/events) et [Queues](https://laravel.com/docs/queues) : listeners, traitement asynchrone et gestion des échecs.
- [Composer — Path repositories](https://getcomposer.org/doc/05-repositories.md#path) : développement de paquets locaux dans un monorepo.
- [Deptrac](https://deptrac.github.io/deptrac/) : définition et contrôle automatisé des frontières entre couches.
- [PHP — versions supportées](https://www.php.net/supported-versions.php) et [PostgreSQL — politique de versions](https://www.postgresql.org/support/versioning/) : vérifier le support au moment de figer les images et dépendances.
- [GitHub — CODEOWNERS](https://docs.github.com/en/repositories/managing-your-repositorys-settings-and-features/customizing-your-repository/about-code-owners) : responsabilités et demandes de revue.
- [Martin Fowler — Monolith First](https://martinfowler.com/bliki/MonolithFirst.html) : pourquoi commencer par un monolithe, puis faire évoluer les frontières à partir de l'expérience.
- [Dribbble](https://dribbble.com/) : inspiration UI/UX pour les propositions originales de tableaux de bord, composants, animations et états de chargement.
- [Recherche de conférences vidéo sur les monolithes modulaires Laravel](https://www.youtube.com/results?search_query=Laravel+modular+monolith+architecture) : ressource complémentaire à sélectionner et valider collectivement.

## Source du cahier des charges

Document de référence fourni pour le projet : *Afree-ERP — Architecture et cahier des charges technique*, version 1.0, 25 novembre 2026. Le PDF n'est pas recopié dans ce dépôt ; ce README en synthétise l'architecture, le périmètre, les modules et les jalons.
