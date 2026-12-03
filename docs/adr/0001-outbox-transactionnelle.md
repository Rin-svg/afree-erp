# 0001 — Outbox transactionnelle pour les événements inter-modules

- Statut : Acceptée
- Date : 2026-12-02

## Contexte

Les modules communiquent par événements métier : une commande confirmée doit déclencher la réservation de stock, la facturation et le reporting. Le README demandait de « garantir la livraison sans perte des événements entre le commit et la mise en file ».

Un événement Laravel émis après commit (`ShouldDispatchAfterCommit`) vit en mémoire. Si le processus s'arrête entre le `COMMIT` et la mise en file Redis, la commande est enregistrée mais l'événement est perdu. Inversement, émettre avant le commit peut publier un événement d'une transaction qui sera annulée.

## Décision

1. **Publication** : `EventPublisher::publish()` insère l'événement dans `base_outbox` **dans la transaction du cas d'usage**, avec l'organisation et l'identifiant de corrélation courants. L'événement et les données métier sont validés ou annulés ensemble.
2. **Contrat d'événement** : un `IntegrationEvent` porte un nom `<module>.<fait>` et une version entière. Le contenu (*payload*) ne contient que des scalaires, des tableaux et des UUID, jamais d'objets ni de modèles du module émetteur. Un changement incompatible crée une nouvelle version. Les consommateurs écoutent la clé exacte `<nom>.v<version>` et reçoivent un `EventEnvelope`.
3. **Relais** (`afree:outbox:relay`, planifié chaque minute, sans chevauchement) :
   - **réservation** : une transaction courte sélectionne les messages dus avec `FOR UPDATE SKIP LOCKED` et repousse leur `available_at` d'un bail (300 s). Plusieurs relais peuvent donc tourner en parallèle sans prendre le même message ni s'attendre ;
   - **livraison** : chaque message est livré dans sa propre transaction, dans le contexte d'organisation et de corrélation de son émetteur. Les écritures des listeners synchrones et le passage à `published` sont validés ensemble ;
   - **échec** : la transaction de livraison est annulée, la tentative et l'erreur sont enregistrées, et le message redevient dû après un délai exponentiel (30 s × 2^(n−1), plafonné à 1 h). Après `max_attempts` (10), il passe en file morte (`failed`) et n'est rejoué que sur demande (`afree:outbox:replay {id}|--all`).
4. **Garantie** : livraison **au moins une fois**. Un relais qui tombe après la réservation laisse expirer le bail et le message est relivré. Les consommateurs doivent donc être idempotents : `Idempotency::once(consommateur, messageId, callback)` enregistre `(consommateur, message_id)` dans `base_inbox` dans la même transaction que l'effet.

## Options écartées

- **Événements après commit seulement** : perte possible entre le commit et la file, ce que l'ADR devait justement éviter.
- **Transaction distribuée base + file (2PC)** : Redis ne la supporte pas, et elle serait coûteuse et fragile pour un monolithe.
- **Change Data Capture (Debezium, réplication logique)** : infrastructure lourde, disproportionnée pour le MVP.
- **Verrou long pendant tout le lot** : bloquer les messages pendant l'exécution des listeners ralentirait les relais concurrents. Le bail donne la même exclusion sans garder de verrou.

## Conséquences

- Ordre : les messages sont livrés par ordre de publication **au sein d'un lot**, mais un message en échec ne bloque pas les suivants. Aucun consommateur ne doit supposer un ordre global ; il s'appuie sur l'état métier et sur la version de l'événement.
- Latence : jusqu'à une minute avec le planificateur. Un déclenchement du relais après commit pourra être ajouté si un cas d'usage l'exige.
- Exploitation : surveiller le nombre de messages `failed` et `pending` anciens. Une commande de purge des messages publiés anciens reste à écrire.
- Tests : `OutboxPublisherTest`, `OutboxRelayTest`, `IdempotentConsumerTest`, et `PostgresConcurrencyTest` pour `SKIP LOCKED` sur PostgreSQL réel.
