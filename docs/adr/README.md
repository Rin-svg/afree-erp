# Décisions d'architecture (ADR)

Chaque ADR consigne une décision structurante, son contexte, les options écartées et ses conséquences. Une ADR acceptée ne se modifie pas : une nouvelle ADR la remplace et le signale dans son statut.

| N° | Titre | Statut |
|---|---|---|
| [0001](0001-outbox-transactionnelle.md) | Outbox transactionnelle pour les événements inter-modules | Proposée |
| [0002](0002-numerotation-sans-trou.md) | Numérotation documentaire sans trou | Proposée |
| [0003](0003-isolation-par-organisation.md) | Isolation des données par organisation | Proposée |
| [0004](0004-rbac-permissions-de-module.md) | RBAC fondé sur les permissions déclarées par les modules | Proposée |

Les ADR restent « Proposée » jusqu'à leur validation en revue de PR par le propriétaire du dépôt.

## Modèle

```markdown
# NNNN — Titre

- Statut : Proposée | Acceptée | Remplacée par NNNN
- Date : AAAA-MM-JJ

## Contexte
## Décision
## Options écartées
## Conséquences
```
