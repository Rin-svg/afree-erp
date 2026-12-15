# Sécurité du socle — exigences et préparation à la production

**Statut :** proposition de baseline à valider ; préparation à la production incomplète
**Périmètre :** hôte Laravel, identité, organisations, autorisations, API, secrets et exploitation. Les règles métier propres aux modules restent sous la responsabilité de leurs contrats et revues respectifs.

Ce document distingue les contrôles présents dans le dépôt des procédures et contrôles qui restent à implémenter ou à configurer. La présence d'un contrôle dans le code ne prouve pas qu'une instance déployée est correctement configurée.

## Décision actuelle

**Ne pas considérer le dépôt comme prêt pour une production contenant des données réelles.** La connexion, l'administration des utilisateurs/rôles, MFA et récupération de mot de passe sont implémentées. Le déploiement, la configuration et l'exploitation de production restent à valider dans l'environnement cible.

## Exigences obligatoires

### Identité et sessions

- Chaque personne dispose d'un compte nominatif ; aucun compte partagé ni inscription publique.
- L'accès est refusé par défaut. Les comptes sont actifs uniquement après approbation par une personne autorisée.
- Les mots de passe sont stockés sous forme hachée et ne sont jamais journalisés. Les comptes à privilèges doivent utiliser une authentification multifacteur.
- Une connexion régénère l'identifiant de session. La déconnexion invalide la session et son jeton CSRF.
- Les cookies de session de production sont `Secure`, `HttpOnly` et `SameSite=Lax` au minimum ; le transport est exclusivement HTTPS. La durée d'inactivité est définie par l'exploitant et reste limitée.
- La suspension ou le départ d'une personne invalide immédiatement ses sessions, ses jetons API et ses accès privilégiés.
- La récupération et le changement de mot de passe utilisent un parcours vérifié, limité en débit, à réponse non révélatrice et avec des jetons à courte durée de vie.

### Autorisations et administration

- Les permissions suivent le moindre privilège et sont vérifiées côté serveur à chaque opération ; masquer un bouton ne constitue pas un contrôle d'accès.
- Les rôles, utilisateurs et données restent cloisonnés par organisation. Un administrateur d'une organisation ne peut pas administrer une autre organisation.
- La création, l'élévation, la modification et la désactivation d'un compte ou d'un rôle sont authentifiées, autorisées, auditées et attribuables à une personne.
- Les privilèges d'administrateur sont rares, nominatifs, revus périodiquement et protégés par MFA. Les accès d'urgence sont temporaires et audités.
- Les opérations normales ne modifient pas directement les tables d'identité ou d'autorisation par SQL.

### API et secrets

- Chaque jeton API a un propriétaire, un usage documenté, des permissions minimales, une expiration imposée et une procédure de révocation vérifiable.
- Les secrets ne sont ni dans Git, ni dans les images, ni dans les logs. Les secrets de production sont distincts des secrets locaux et CI ; leur rotation et leur révocation sont documentées.
- Les endpoints API appliquent authentification, autorisation, isolation d'organisation, validation, limitation de débit et réponses d'erreur sans fuite d'informations.
- Les erreurs, journaux et événements ne contiennent ni mot de passe, ni jeton brut, ni secret, ni données personnelles non nécessaires.

### Hébergement et exploitation

- Les déploiements utilisent HTTPS, une configuration de proxy de confiance explicitement limitée, `APP_ENV=production`, `APP_DEBUG=false`, une `APP_KEY` unique et des cookies sécurisés.
- PostgreSQL, Redis, les workers et les outils d'administration ne sont pas exposés publiquement. Les droits système et fichiers sont minimaux.
- Les sauvegardes de base et fichiers sont chiffrées, protégées contre l'effacement et restaurées régulièrement dans un environnement isolé.
- Les erreurs applicatives, échecs de jobs, saturation des files, indisponibilité des services et événements de sécurité sont surveillés avec des alertes et une politique de conservation.
- Les dépendances et images sont mises à jour selon un processus contrôlé ; CI, audit des dépendances et détection de secrets restent obligatoires.
- Un plan de réponse aux incidents couvre la révocation des accès, la rotation des secrets, la préservation des journaux, la restauration et la notification des personnes concernées.

## État vérifié dans le dépôt

| Domaine | Contrôles présents | Écarts et conséquence |
|---|---|---|
| Connexion web | Pas d'inscription publique ; hachage Laravel ; limitation à 5 tentatives par minute et par adresse/IP ; session régénérée à la connexion ; déconnexion invalidante ; comptes inactifs refusés. Les administrateurs doivent activer MFA avant d'accéder aux fonctions privilégiées ; TOTP est vérifié à la connexion, les codes de récupération sont à usage unique et les codes TOTP déjà utilisés sont rejetés. `mfa_secret` est chiffré, les codes de récupération hachés. | Le secret de chiffrement dépend de `APP_KEY` : sa gestion et sa rotation doivent être testées avant déploiement. Les paramètres de session de production doivent être configurés et validés. |
| Récupération du compte | Routes de demande et de réinitialisation de mot de passe ; réponse identique si l'adresse existe ou non ; limitation par IP et durée du jeton limitée à 60 minutes. Une réinitialisation incrémente `auth_version`, révoque les jetons API et conserve MFA afin que le lien seul ne contourne pas le second facteur. Le démarrage de production refuse les mailers `log`/`array`, y compris comme repli ; `afree:ops:mail-smoke` permet de tester une livraison réelle. | Le transport d'e-mail doit être configuré avec TLS, surveillé et testé dans l'environnement cible. Une perte simultanée du facteur et de tous les codes de récupération nécessite une procédure d'assistance contrôlée. |
| Comptes, rôles et organisation | `afree:users:create` est un bootstrap à usage unique du premier administrateur. Les pages protégées `/admin/users`, `/admin/roles` et `/admin/organization` permettent de gérer les comptes, les rôles, les permissions et les paramètres de l'organisation ; la dernière exige `base.organization.manage`. Cloisonnement par organisation, audit et conservation d'au moins un administrateur actif sont imposés côté serveur. | Aucun mécanisme d'invitation ou de changement obligatoire du mot de passe temporaire n'est fourni ; la remise des identifiants doit faire l'objet d'une procédure opérateur sûre. Les contrôles d'administration ne remplacent pas une revue périodique des accès. |
| Autorisation et sessions | RBAC côté serveur ; les jetons ne peuvent pas élargir les droits du compte ; les routes protégées vérifient l'état actif et la version de session. La désactivation révoque les jetons, les cookies de rappel et invalide les sessions aux requêtes suivantes. Les comptes détenant `base.users.manage`, `base.roles.manage` ou `base.organization.manage` doivent activer MFA avant d'accéder aux fonctions privilégiées, sur le web comme sur l'API. Tests dans `AccountAdministrationTest`, `MfaAccountTest`, `PasswordRecoveryTest` et `ApiTokensTest`. | Une session déjà établie est rejetée à sa prochaine requête protégée. Un test de déploiement doit confirmer le comportement avec le store de sessions distribué et plusieurs workers. |
| Jetons API | Sanctum ; jetons stockés sous forme hachée ; permissions sélectionnées parmi celles du compte ; expiration par défaut de 90 jours, maximum configurable de 365 jours ; page de compte pour lister et révoquer ses propres jetons ; émission et révocation auditées. Le CLI d'émission est désactivé en production. | Configurer une durée d'expiration adaptée et tester périodiquement la révocation dans l'environnement de déploiement. |
| HTTP et navigateur | Middleware de sécurité : CSP, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` et HSTS lorsque la requête est reconnue HTTPS. Protection CSRF fournie par le groupe web Laravel. | HSTS dépend de la reconnaissance correcte de HTTPS par Laravel et son proxy. Valider le proxy de confiance et les en-têtes en conditions de déploiement réelles. |
| Configuration locale | `.env.example` désactive le mode debug, mais utilise `APP_ENV=local`, HTTP, `SESSION_SECURE_COOKIE=false`, `SESSION_ENCRYPT=false` et Mailpit. | Ces valeurs sont exclusivement locales : ne pas déployer `.env.example` ni `docker-compose.yml` comme configuration de production. Le Compose actuel monte le dépôt dans les conteneurs et publie le web en HTTP et Mailpit. |
| Contrôle continu | CI exécute tests, migrations réversibles, audit Composer, PHPStan, Pint, Deptrac, lint OpenAPI et Gitleaks. | La CI ne valide pas les secrets/configurations d'une instance de production, la restauration de sauvegarde, le parcours d'administration ou une revue périodique des accès. |
| Exploitation | `docs/security/production-operations.md` décrit le déploiement, les accès, les sauvegardes, la surveillance et la réponse aux incidents. Les scripts `ops/postgres-backup.sh` / `ops/postgres-restore.sh` chiffrent les dumps avec age, vérifient leur checksum et refusent les restaurations vers une base non vide ; la CI teste une restauration PostgreSQL isolée. `queue:monitor` génère un warning structuré en cas de file saturée ; la production refuse les files `sync`/`null` et l'absence de persistance des jobs échoués. En dehors de l'environnement local, l'entrypoint ne migre pas les replicas. | Le dépôt ne fournit pas de plateforme de production, de rétention hors site, de coffre age, de sauvegarde/restauration de `storage/app`, ni de service de logs/alertes. Il faut configurer et éprouver ces mécanismes, le proxy TLS, l'e-mail et la restauration dans l'environnement réel. |

Les formulaires de récupération utilisent le broker Laravel (`base_password_reset_tokens`) et le lien de réinitialisation conserve l'exigence MFA si elle était déjà activée sur le compte.

## Procédures requises avant mise en production

Les étapes ci-dessous définissent la procédure cible. Les étapes marquées **bloquantes** ne sont pas actuellement exécutables de bout en bout avec les commandes et routes du dépôt.

### Mise en service initiale — bloquante

1. Générer les secrets dans le gestionnaire de secrets de l'environnement ; ne pas copier les valeurs locales.
2. Déployer via un artefact immuable derrière un proxy HTTPS configuré explicitement ; vérifier les en-têtes, les cookies, `APP_DEBUG=false` et l'absence d'accès public à PostgreSQL, Redis et Mailpit.
3. Créer le premier compte nominatif par un canal opérateur authentifié, puis lui attribuer le rôle initial minimal et activer MFA.
4. Tester une connexion, une action autorisée, une action refusée et l'accès à une autre organisation ; vérifier leurs traces d'audit sans secrets.

Le bootstrap interactif `afree:users:create` crée le premier compte administrateur et son organisation. Les créations suivantes se font via les pages d'administration autorisées. Après connexion initiale, l'administrateur doit configurer une application TOTP et conserver les codes de récupération avant d'accéder à l'administration ou aux API privilégiées.

**Blocage actuel :** vérifier l'émission réelle des courriels de récupération, le secret applicatif et les paramètres HTTPS dans l'environnement cible. Ne pas contourner les contrôles par des insertions SQL manuelles en production.

### Arrivée, changement de rôle et départ — bloquants

- Toute demande est approuvée par un responsable identifié ; l'opérateur vérifie l'organisation, le rôle et la date d'effet.
- Toute attribution ou élévation de rôle est auditée. Les accès privilégiés font l'objet d'une seconde approbation.
- Au départ ou en cas de compromission : désactiver le compte, révoquer ses sessions et jetons, retirer les accès externes et vérifier l'audit.
- Réviser périodiquement les comptes actifs, rôles d'administrateur, jetons et comptes sans connexion récente.

Les pages d'administration permettent de désactiver un compte, ce qui révoque ses jetons et invalide ses sessions à la prochaine requête protégée. Au départ d'une personne, l'opérateur doit également vérifier les accès externes et les journaux d'audit. La désactivation du compte ne révoque pas les secrets externes détenus par cette personne.

La perte de l'application TOTP se récupère par un code à usage unique. En cas de perte simultanée de tous les codes, une assistance doit vérifier l'identité hors bande et consigner son approbation avant toute remise à zéro de MFA.

### Émission et révocation des jetons API — bloquante

- Avant émission, approuver le propriétaire et l'usage ; utiliser un nom explicite, les permissions strictement nécessaires et une expiration courte définie par la politique de l'installation.
- Transmettre le secret une seule fois par un canal sécurisé ; ne jamais l'ajouter à un ticket, dépôt, journal ou variable partagée.
- À l'expiration, au changement de propriétaire ou en cas d'incident, révoquer le jeton et confirmer qu'il ne permet plus aucune requête.

La page « Jetons API » est le seul parcours de gestion activé en production ; elle ne permet de voir le secret qu'une fois à la création et chaque utilisateur ne peut révoquer que ses propres jetons.

### Sauvegarde et incident

- Avant lancement, documenter responsable, fréquence, chiffrement, conservation et emplacement isolé des sauvegardes PostgreSQL et des fichiers.
- Réaliser une restauration complète dans un environnement isolé avant lancement, puis à intervalles définis ; consigner durée et intégrité vérifiée.
- En cas d'incident, préserver les journaux, contenir l'accès compromis, révoquer les sessions et jetons, faire tourner les secrets concernés, restaurer si nécessaire et documenter les décisions.

**Blocage actuel :** ces mécanismes dépendent de l'environnement d'hébergement et ne sont pas fournis par le Compose local.

## Critères d'acceptation avant production

- [x] Parcours d'administration sûr : créer/modifier/désactiver/réactiver des comptes, attribuer/révoquer des rôles et permissions, révoquer les jetons, invalider les sessions et auditer les opérations avec contrôles d'organisation.
- [x] MFA TOTP obligatoire pour les comptes administrateurs ; codes de récupération à usage unique ; parcours de réinitialisation du mot de passe à réponse non révélatrice et limité en débit.
- [x] Expiration définie lors de l'émission des nouveaux jetons API ; révocation vérifiée ; aucune capacité de jeton ne dépasse les rôles de son propriétaire.
- [x] Tests automatisés ciblés : compte suspendu refusé, sessions/jetons révoqués, isolation organisationnelle, refus par défaut et réponse de récupération non révélatrice.
- [ ] Configuration de production vérifiée automatiquement ou par une étape de déploiement : HTTPS, cookies sécurisés, debug désactivé, secrets distincts, proxy limité et services internes non exposés.
- [ ] Sauvegarde restaurée avec succès ; supervision, alertes et procédure d'incident exercées.
- [ ] Revue des accès privilégiés, de la conservation des données et des obligations légales de l'installation terminée.

Toute exception à ces exigences doit être documentée, limitée dans le temps, approuvée par le responsable de l'installation et accompagnée d'une mesure compensatoire. Une exception ne remplace pas l'approbation de mise en production.
