# 0005 — Transactions et cohérence entre modules

- Statut : Acceptée
- Date : 2026-12-03

## Contexte

Les modules du monolithe partagent PostgreSQL, mais doivent garder des frontières de domaine qui permettent leur évolution indépendante. Une transaction SQL unique traversant plusieurs modules semble pratique pour une vente et une réservation de stock, mais lie leurs schémas, connexions, ordres de déploiement et modes d'exécution. Elle rend aussi les effets de bord difficiles à reprendre après une panne.

L'ADR 0001 fournit déjà une outbox transactionnelle et une livraison au moins une fois avec consommateurs idempotents.

## Décision

1. **Une transaction appartient à un seul module.** Un cas d'usage ne modifie atomiquement que les données et invariants dont son module est propriétaire. Il ne transmet pas sa transaction, sa connexion ou un modèle à un autre module.
2. **Contrats synchrones** : les appels synchrones inter-modules sont réservés aux lectures et validations sans effet de bord. Ils passent par une interface publique et des DTO typés ; ils ne sont pas inclus dans une transaction qui écrit les données du module appelé.
3. **Changements d'état inter-modules** : ils passent par des événements d'intégration versionnés, enregistrés dans l'outbox au sein de la transaction du producteur, puis consommés de manière idempotente. La cohérence est éventuelle et son état doit être explicite dans le domaine consommateur.
4. **Processus métier multi-modules** : un workflow qui nécessite plusieurs changements d'état est orchestré comme un processus durable (saga/process manager), avec états en attente, reprises et actions compensatoires définies par le domaine. Il ne prétend pas à l'atomicité globale.
5. **Exemple stock/vente** : la vente émet une demande de réservation ; le stock publie une confirmation ou un refus. La vente ne marque la commande confirmée qu'après la confirmation du stock. Toute exigence future de réservation synchrone et atomique nécessite une nouvelle ADR et une preuve d'intégration qui documente la connexion partagée, les verrous, les échecs et les limites de déploiement.

## Options écartées

- **Transaction SQL distribuée entre modules** : elle couple les modules aux mêmes connexion, base et ordre d'exécution et n'est pas portable vers une extraction ultérieure.
- **Transaction unique du cas d'usage consommateur** : elle ferait dépendre l'atomicité d'une frontière qui n'appartient pas au consommateur.
- **Appel synchrone avec effet de bord sans outbox** : une panne entre les commits peut laisser les modules dans des états divergents, sans trace fiable ni reprise.

## Conséquences

- Les opérations inter-modules peuvent rester temporairement en attente ; les API et interfaces doivent exposer cet état plutôt que le masquer.
- Chaque consommateur est idempotent et possède une voie de reprise observable ; les actions compensatoires sont spécifiques au workflow.
- Un test de module peut remplacer les contrats des autres domaines par les faux de test publiés dans `Afree\Base\Contracts\Testing`.
- Les tests de concurrence et d'isolation de chaque transaction restent requis sur PostgreSQL ; ils ne prouvent pas une atomicité inter-modules.
