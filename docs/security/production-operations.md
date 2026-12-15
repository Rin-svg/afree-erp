# Procédures d'exploitation de sécurité — Afree-ERP

Ce guide complète `production-baseline.md`. Il décrit les opérations à exécuter par l'équipe responsable de l'installation. Le `docker-compose.yml` présent dans le dépôt reste un environnement local : il ne constitue pas un déploiement de production.

## Préparation de l'environnement

Avant le premier déploiement :

1. Construire l'image depuis un commit approuvé et immuable ; conserver son digest et les résultats CI. Ne pas monter le dépôt dans les conteneurs applicatifs de production.
2. N'exposer publiquement que le proxy HTTPS. Garder PHP-FPM, PostgreSQL, Redis, workers, scheduler et outils d'administration sur un réseau privé ; désactiver Mailpit.
3. Créer des identifiants PostgreSQL distincts pour les migrations et l'application. L'utilisateur d'exécution ne reçoit que les droits nécessaires au fonctionnement courant.
4. Générer `APP_KEY` une seule fois dans le gestionnaire de secrets, propre à l'installation. Ne pas la commiter, l'afficher dans les journaux, ni la régénérer lors d'un redéploiement. Restreindre et tester son accès de secours : elle chiffre notamment les secrets MFA.
5. Définir `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax` ou `strict`, ainsi qu'un `SESSION_DRIVER` partagé (`redis` ou `database`). Le démarrage de l'application refuse les valeurs de production manifestement non sûres.
6. Définir `TRUSTED_PROXIES` avec les adresses/CIDR exacts des proxies qui terminent TLS. Ne jamais utiliser `*` sans une justification et une revue dédiées. Vérifier que Laravel reconnaît HTTPS et que les cookies portent `Secure`.
7. Configurer un transport d'e-mail externe avec TLS et une adresse d'expédition contrôlée. `MAIL_MAILER=log`, `array` et les mailers de repli qui les contiennent sont refusés en production afin que les liens de récupération ne finissent pas dans les logs.
8. Définir `QUEUE_CONNECTION=redis` (ou un service durable équivalent), un `QUEUE_FAILED_DRIVER` persistant, et des processus séparés pour les workers et le scheduler. Le démarrage de production refuse les connexions `sync`/`null`, les jobs échoués non persistés, et ne lance pas les migrations par replica.
9. Définir `LOG_CHANNEL=stderr` et un niveau adapté (`info` ou `warning`), puis transférer les sorties vers une plateforme centralisée avec contrôle d'accès, conservation et alertes. Les alertes ne sont pas provisionnées par le dépôt.
10. Configurer les sauvegardes PostgreSQL chiffrées, les clés d'age, le stockage persistant des fichiers (`storage/app`) et les rétentions. Garder la clé privée de restauration dans un coffre distinct, jamais sur le serveur applicatif.
11. Séparer les identités et permissions pour l'application, les migrations, les sauvegardes et l'administration. Ne pas exposer les interfaces d'administration ou les ports internes à Internet.

## Déploiement d'une version

1. Vérifier commit, revue, CI, audit des dépendances, image et digest. Publier un artefact immuable et conserver l'identifiant de la version précédente.
2. Prendre et vérifier une sauvegarde de la base et des fichiers avant toute migration à risque. Le compte applicatif n'a pas le droit de créer ou restaurer une sauvegarde.
3. Injecter les secrets par le gestionnaire de secrets, puis exécuter une tâche de release unique avec l'identité de migration : `php artisan package:discover --ansi`, `php artisan migrate --force`, `php artisan afree:modules:discover`, puis les caches de configuration et de vues. Ne pas lancer ces commandes en parallèle sur chaque replica.
4. Le conteneur PHP utilise le même `docker/php/entrypoint.sh` que le Compose local, mais avec `APP_ENV=production` il ne migre ni ne découvre les modules au démarrage. Exécuter explicitement les commandes de release ci-dessus ; garder les workers et le serveur web sur l'image immuable.
5. Redémarrer les workers sur la nouvelle version (`php artisan queue:restart`) et vérifier que le scheduler est actif. Vérifier `/up` comme contrôle de vie, les journaux, les erreurs, le backlog, les jobs échoués et les échéances des tâches.
6. Depuis un compte de test contrôlé, vérifier connexion, MFA, réinitialisation de mot de passe, autorisation refusée, isolation organisationnelle et révocation d'un jeton. Confirmer les cookies HTTPS et exécuter le test d'envoi décrit ci-dessous.
7. Conserver l'image précédente et un plan de retour arrière. Un retour du code n'annule pas les migrations ; n'exécuter aucune restauration de production sans décision d'incident, sauvegarde des écritures actuelles et analyse du RPO.

## Bootstrap et administration des accès

- Exécuter `php artisan afree:users:create` une seule fois depuis un terminal opérateur protégé, avec un accès interactif. Le mot de passe est saisi sans écho ; ne pas le placer dans les arguments, l'historique shell, un ticket ou une session enregistrée.
- Après la première connexion, configurer MFA TOTP et conserver les codes de récupération dans un coffre approuvé. Les routes et API privilégiées restent bloquées tant que MFA n'est pas activée.
- Créer au moins deux administrateurs nominatifs et actifs pour assurer la continuité ; chaque administrateur configure sa propre MFA. Ne pas partager les identifiants ou les codes de récupération.
- Pour chaque arrivée, confirmer l'identité, l'organisation, le rôle et la date d'effet avant création. Attribuer le minimum de permissions. La remise d'un mot de passe initial doit utiliser un canal vérifié ; le produit ne fournit pas encore d'invitation avec changement obligatoire.
- À chaque changement de rôle, vérifier l'audit et la capacité effective. Réviser régulièrement les comptes, rôles d'administrateur, permissions et dates de dernière connexion.
- Pour un départ ou une compromission, désactiver le compte depuis `/admin/users`. Cette action incrémente la version d'authentification, invalide les anciennes sessions aux requêtes protégées, révoque ses jetons API et ses cookies de rappel. Vérifier aussi les clés externes, comptes de service, accès d'hébergement et journaux.
- En cas de perte du facteur TOTP, utiliser un code de récupération. Si tous les codes sont perdus, un autre administrateur déjà protégé par MFA peut réinitialiser le facteur du compte depuis l'administration. Si aucun administrateur ne peut agir, utiliser `php artisan afree:users:mfa-reset <email> --incident=<reference>` depuis un hôte d'administration contrôlé ; le terminal exige deux identifiants opérateur distincts et une confirmation. Vérifier l'identité hors bande, obtenir une seconde approbation, consigner l'incident et exiger une nouvelle inscription MFA. Ne jamais réinitialiser son propre facteur ni modifier les tables directement.
- Après une réinitialisation de mot de passe, conserver MFA, contrôler les événements d'audit et demander à la personne de se reconnecter. Les jetons API et anciennes sessions sont révoqués.

## Jetons API et secrets

- Émettre un jeton depuis `/account/api-tokens` après approbation de son propriétaire, son usage et ses permissions. Utiliser un nom explicite, la durée la plus courte possible et, au plus, la durée maximale configurée.
- Remettre le secret une seule fois par un coffre ou canal approuvé. Ne jamais le mettre dans Git, une commande, un journal, un ticket ou une capture d'écran.
- Tester la révocation depuis la page de compte ; en cas de départ ou d'incident, révoquer également les secrets conservés dans les systèmes externes.
- Inventorier et renouveler les secrets de base de données, SMTP, stockage et intégrations selon la politique de l'installation. Rotation de `APP_KEY` nécessite une procédure spécifique de rechiffrement des données et ne doit pas être faite comme une simple rotation d'identifiant.

## Sauvegarde et restauration PostgreSQL

Les scripts `ops/postgres-backup.sh` et `ops/postgres-restore.sh` produisent un dump PostgreSQL au format custom, chiffré avec `age`, accompagné d'un checksum SHA-256. Le script de restauration vérifie le checksum et refuse une base cible qui contient déjà des tables ; il n'utilise ni `--clean` ni une suppression de schéma.

1. Installer `pg_dump`, `pg_restore`, `psql`, `age` et `age-keygen` sur un hôte d'exploitation contrôlé. Fournir `PGHOST`, `PGPORT`, `PGDATABASE`, `PGUSER` et un `PGPASSFILE` accessible uniquement à l'opérateur (mode `0600`). Utiliser un rôle de lecture dédié pour le dump.
2. Définir `BACKUP_DIR` sur un stockage chiffré, distinct du compte applicatif, et `BACKUP_AGE_RECIPIENT` sur le destinataire public d'une clé age. Exécuter `bash ops/postgres-backup.sh` via un ordonnanceur sécurisé. Copier ensuite l'archive et son fichier `.sha256` vers un stockage hors site immuable avec rétention et suppression contrôlée.
3. Vérifier les codes de sortie et l'existence des deux artefacts. Alerter en cas d'échec ou d'absence de sauvegarde à l'échéance. Le script ne supprime pas les anciennes sauvegardes et ne les téléverse pas : la rétention et la copie hors site sont à configurer dans la plateforme d'exploitation.
4. Pour une restauration d'essai, créer une base **vide et isolée** avec les extensions nécessaires ; fournir `BACKUP_AGE_IDENTITY_FILE` depuis le coffre de récupération et les paramètres PostgreSQL du serveur de test. Lancer par exemple `PGDATABASE=afree_restore_test bash ops/postgres-restore.sh /secure-backups/afree.dump.age`, puis vérifier `php artisan migrate:status`, les comptes/organisations attendus, et un contrôle applicatif avant d'autoriser tout accès.
5. Ne jamais diriger le script vers la base de production active. Il ne remplace pas un point-in-time recovery, la sauvegarde des rôles/configurations PostgreSQL ni la procédure d'incident. Après un incident, protéger d'abord les écritures actuelles et obtenir l'approbation de restauration.

La suite CI exécute `bash ops/test-postgres-backup.sh` contre PostgreSQL 16 : elle crée une base temporaire, chiffre son dump avec une clé jetable, restaure dans une base vierge, vérifie une ligne connue, puis confirme le refus d'une cible non vide et d'une archive altérée. Ce test prouve le chemin technique, pas la rétention, l'accès au coffre ni la restauration de l'environnement cible.

Les fichiers locaux peuvent contenir des pièces jointes : sauvegarder et restaurer `storage/app` (et tout stockage persistant configuré) avec le mécanisme de snapshot/versioning de l'hébergeur, dans le même plan de cohérence que la base. Le dépôt ne fournit pas de script générique de sauvegarde des volumes ou d'objets ; cette restauration doit donc faire l'objet d'un essai séparé documenté dans l'environnement cible.

## E-mails, journaux, files et tâches planifiées

- Configurer les secrets SMTP par le coffre de l'environnement, par exemple `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtp`, `MAIL_HOST`, `MAIL_PORT=587`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` et `MAIL_FROM_NAME`. Utiliser STARTTLS ou TLS selon le fournisseur, un domaine d'expédition vérifié et des identifiants dédiés ; ne pas placer de secrets dans les arguments CLI ou les journaux.
- Après déploiement, exécuter `php artisan afree:ops:mail-smoke ops@example.test` depuis un hôte d'administration en remplaçant l'adresse par une boîte de test contrôlée. Le message porte une référence de corrélation ; confirmer sa réception et l'événement de livraison/rebond chez le fournisseur. Ce contrôle envoie réellement un e-mail. Tester aussi le parcours de récupération et son expiration avant l'ouverture aux utilisateurs.
- Envoyer les logs vers `stderr` (`LOG_CHANNEL=stderr`) et les collecter depuis les processus web, scheduler et workers. Alerter sur les erreurs applicatives, `queue.busy`, jobs échoués, indisponibilité de PostgreSQL/Redis, redémarrages et absence de heartbeat du scheduler. La plateforme doit expurger les données personnelles selon sa politique ; ne jamais journaliser mots de passe, codes MFA, codes de récupération ou jetons bruts.
- Superviser un worker avec un gestionnaire de processus et une commande telle que `php artisan queue:work redis --queue=default --sleep=3 --tries=3 --backoff=10 --timeout=60 --max-time=3600`. `--timeout` doit rester inférieur au `retry_after` de la connexion (90 secondes ici). Après déploiement, exécuter `php artisan queue:restart` puis vérifier les processus et `php artisan queue:failed`. Ne pas relancer tous les jobs échoués avant d'avoir corrigé la cause.
- À intervalle régulier (par exemple chaque minute), exécuter `php artisan queue:monitor redis:default --max=100 --json`. Au dépassement du seuil Laravel émet `QueueBusy`, enregistré en warning `queue.busy` avec connexion, nom de file et taille ; connecter ce signal à une alerte de la plateforme. Ajuster le seuil à la charge mesurée et suivre aussi l'âge du plus ancien job.
- Exécuter `php artisan schedule:run` chaque minute avec Cron ou un ordonnanceur géré, sous une identité non privilégiée. Les sorties doivent être collectées ; surveiller l'exécution périodique et les échecs depuis la plateforme. `php artisan schedule:list` permet de vérifier les tâches enregistrées : le socle programme `afree:outbox:relay` chaque minute avec `withoutOverlapping`. `/up` n'est qu'un contrôle de vie HTTP et ne prouve ni l'activité du scheduler ni le traitement des files.
- Conserver la liste des seuils, responsables, canaux d'alerte, procédures d'escalade et résultats de tests. Aucune plateforme d'observabilité, d'ordonnancement ou de sauvegarde n'est incluse/provisionnée par le dépôt.

## Réponse à incident

1. Ouvrir un incident avec responsable, heure de détection, périmètre et décisions.
2. Préserver les journaux et artefacts utiles sans copier de secrets dans le dossier d'incident.
3. Désactiver le compte concerné, révoquer ses jetons, désactiver les credentials externes touchés et renouveler uniquement les secrets possiblement compromis.
4. Si `APP_KEY` est concernée, traiter les données chiffrées et sessions comme compromises ; planifier une rotation compatible et forcer la déconnexion générale.
5. Déterminer les organisations et données concernées, vérifier sauvegardes/restauration, appliquer les obligations de notification et consigner les actions correctives.
6. Après remédiation, vérifier MFA, sessions, jetons, accès externes et audit ; documenter les preuves de clôture et les actions restantes.

## Conditions de mise en service

La mise en production reste bloquée tant que la configuration effective HTTPS/proxy, l'envoi d'e-mail, le stockage partagé de sessions, la restauration de sauvegarde, les alertes, le processus d'approbation et le test de révocation n'ont pas été vérifiés dans l'environnement cible. La documentation ne remplace pas ces essais ni une revue de sécurité indépendante.
