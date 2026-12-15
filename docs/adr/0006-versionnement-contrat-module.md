# 0006 — Versionnement du contrat de module

- Statut : Acceptée
- Date : 2026-12-15

## Contexte

Le schéma de manifeste, les interfaces de `Afree\Base\Contracts` et le cycle de vie des modules étaient utilisés, mais aucun numéro stable ne permettait aux modules de déclarer précisément le contrat du socle attendu. Les contraintes de versions techniques étaient également plus larges que les versions effectivement exercées par la CI.

## Décision

- Publier le premier contrat stable sous `afree/base` 1.0.0.
- Les modules déclarent `afree_base: ^1.0` dans `module.json` et `afree/base: ^1.0` dans Composer ; le résolveur valide ces contraintes avant toute installation ou activation.
- Le module `afree_demo` est le test d'intégration de référence.
- La matrice de support publiée est PHP 8.3–8.5, Laravel 12.x et PostgreSQL 16.x ; la CI vérifie chaque version déclarée de PHP et le PostgreSQL supporté.
- Le versionnement de Composer, celui des événements et celui des API HTTP restent distincts.
- Une rupture de contrat public nécessite une version majeure, une migration documentée et une nouvelle validation d'intégration.

## Options écartées

- Laisser chaque module cibler implicitement la version courante du socle : cela rend les mises à jour non reproductibles.
- Faire dépendre la version des contrats PHP du numéro des événements ou des routes HTTP : leurs cycles d'évolution sont indépendants.
- Déclarer toutes les versions majeures de PHP, Laravel et PostgreSQL supportées sans les valider en CI.

## Conséquences

- Les modules existants ciblent `^1.0` et échouent explicitement si une autre version du socle est disponible.
- `composer.lock`, la CI et le guide de support doivent évoluer ensemble lors d'une nouvelle version majeure d'un runtime.
- Laravel 12 doit être remplacé avant la fin de son support de sécurité, prévue le 24 février 2027 ; ce changement peut rester compatible avec le contrat module 1.x si ses interfaces publiques ne changent pas.
