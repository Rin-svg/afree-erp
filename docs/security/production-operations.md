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
7. Configurer un transport d'e-mail de production avec TLS, une adresse d'expédition contrôlée et une surveillance des erreurs. Les liens de récupération expirent après 60 minutes ; effectuer un test réel de livraison et d'expiration.
8. Configurer stockage, files, sessions, cache, journaux et sauvegardes avec des comptes séparés, un chiffrement approprié et une conservation définie. Ne pas exposer les interfaces d'administration ou les ports internes à Internet.

## Déploiement d'une version

1. Vérifier commit, revue, CI, audit des dépendances, image et digest.
2. Réaliser une sauvegarde cohérente de la base et des fichiers avant une migration destructive ou non rétrocompatible.
3. Déployer l'image approuvée ; exécuter `php artisan migrate --force` avec l'identité de migration.
4. Démarrer les processus web, queue et scheduler avec leur identité non privilégiée. Vérifier le health check `/up`, les files, les journaux et l'absence de secrets dans les erreurs.
5. Depuis un compte de test contrôlé, vérifier connexion, MFA, réinitialisation de mot de passe, autorisation refusée, isolation organisationnelle et révocation d'un jeton. Confirmer les cookies HTTPS et l'envoi d'e-mail.
6. Conserver l'image précédente et la procédure de retour arrière. Ne pas restaurer une sauvegarde ancienne sans évaluer les écritures postérieures à cette sauvegarde.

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

## Sauvegarde, restauration et surveillance

- Définir par écrit les responsables, fréquence, RPO/RTO, chiffrement, conservation et stockage séparé des sauvegardes PostgreSQL et des fichiers.
- Protéger les sauvegardes contre les suppressions ou modifications depuis le compte de production ; tester la restauration dans un environnement isolé au lancement, puis selon un calendrier défini.
- Après restauration, vérifier intégrité, migrations, accès, envoi d'e-mail et cohérence des fichiers avant toute ouverture aux utilisateurs.
- Centraliser les erreurs applicatives, échecs de jobs, saturation des files, indisponibilité des dépendances, alertes système et événements d'authentification. Contrôler les droits de lecture et la durée de conservation ; ne pas journaliser mots de passe, codes MFA, codes de récupération ou jetons bruts.

## Réponse à incident

1. Ouvrir un incident avec responsable, heure de détection, périmètre et décisions.
2. Préserver les journaux et artefacts utiles sans copier de secrets dans le dossier d'incident.
3. Désactiver le compte concerné, révoquer ses jetons, désactiver les credentials externes touchés et renouveler uniquement les secrets possiblement compromis.
4. Si `APP_KEY` est concernée, traiter les données chiffrées et sessions comme compromises ; planifier une rotation compatible et forcer la déconnexion générale.
5. Déterminer les organisations et données concernées, vérifier sauvegardes/restauration, appliquer les obligations de notification et consigner les actions correctives.
6. Après remédiation, vérifier MFA, sessions, jetons, accès externes et audit ; documenter les preuves de clôture et les actions restantes.

## Conditions de mise en service

La mise en production reste bloquée tant que la configuration effective HTTPS/proxy, l'envoi d'e-mail, le stockage partagé de sessions, la restauration de sauvegarde, les alertes, le processus d'approbation et le test de révocation n'ont pas été vérifiés dans l'environnement cible. La documentation ne remplace pas ces essais ni une revue de sécurité indépendante.
