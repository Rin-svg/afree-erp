# 0002 — Numérotation documentaire sans trou

- Statut : Acceptée
- Date : 2026-12-02

## Contexte

Les factures, avoirs et autres pièces doivent porter des numéros consécutifs et sans trou, par organisation et par exercice. Le README demandait de définir ce comportement « sous concurrence et en cas de rollback ».

Les séquences PostgreSQL (`nextval`) ne conviennent pas : elles ne sont pas transactionnelles, donc un `ROLLBACK` consomme quand même le numéro et crée un trou. Un `MAX(numero) + 1` sans verrou donne le même numéro à deux transactions simultanées.

## Décision

`DocumentNumberer::next(SequenceDefinition, ?date)` :

1. **refuse de s'exécuter hors transaction** (`NumberingRequiresTransaction`) : un numéro pris puis validé seul serait perdu si l'enregistrement du document échouait ensuite ;
2. crée si besoin le compteur `(organization_id, sequence_key, period)` de `base_document_sequences` avec `INSERT … ON CONFLICT DO NOTHING` (un créateur concurrent attend sur la clé primaire puis ne fait rien) ;
3. **verrouille la ligne** avec `SELECT … FOR UPDATE` jusqu'à la fin de la transaction de l'appelant, l'incrémente et formate le numéro (`FAC-2026-00042`).

Une transaction concurrente sur la même séquence attend la fin de la première. Si celle-ci est annulée, l'incrément l'est aussi et le numéro est réutilisé : aucun trou.

Le découpage en périodes (`SequenceReset::Yearly`, `Monthly` ou `Never`) est calculé à partir de la **date du document**, pas de la date système.

## Options écartées

- **Séquence PostgreSQL** : non transactionnelle, donc des trous à chaque rollback.
- **Numéro attribué de façon asynchrone après validation** (le document reste « brouillon » jusqu'à numérotation) : supprime la contention, mais ajoute un état intermédiaire et un traitement de fond. À reconsidérer si la contention devient mesurable.
- **Verrou consultatif (`pg_advisory_xact_lock`)** : équivalent mais propre à PostgreSQL et moins lisible que le verrou de ligne. Il n'apporte rien ici.

## Conséquences

- Toutes les pièces d'une même séquence sont **sérialisées**. La transaction qui numérote doit rester courte : numéroter en dernier, juste avant l'insertion, et ne faire aucun appel réseau pendant qu'elle est ouverte.
- Une attente trop longue ou un interblocage remonte sous forme de `QueryException` (par exemple `55P03` avec `lock_timeout`). Le cas d'usage peut alors réessayer.
- Les documents numérotés ne sont jamais supprimés : on les annule par un document inverse (avoir), conformément aux règles du README.
- SQLite sérialise toutes les écritures, ce qui ne prouve rien sur le verrouillage. `PostgresConcurrencyTest` vérifie sur PostgreSQL réel l'attente du verrou, la réutilisation après rollback, et la contiguïté des numéros avec quatre processus concurrents et des annulations volontaires. Ce test échoue si l'on retire `lockForUpdate()`.
