# Décisions d'architecture (ADR)

Chaque ADR consigne une décision structurante, son contexte, les options écartées et ses conséquences. Une ADR acceptée ne se modifie pas : une nouvelle ADR la remplace et le signale dans son statut.

| N° | Titre | Statut |
|---|---|---|
| [0001](0001-outbox-transactionnelle.md) | Outbox transactionnelle pour les événements inter-modules | Acceptée |
| [0002](0002-numerotation-sans-trou.md) | Numérotation documentaire sans trou | Acceptée |
| [0003](0003-isolation-par-organisation.md) | Isolation des données par organisation | Acceptée |
| [0004](0004-rbac-permissions-de-module.md) | RBAC fondé sur les permissions déclarées par les modules | Acceptée |
| [0005](0005-transactions-inter-modules.md) | Transactions et cohérence entre modules | Acceptée |
| [0006](0006-versionnement-contrat-module.md) | Versionnement du contrat de module | Acceptée |

Les ADR marquées « Acceptée » sont actives pour l'implémentation. Toute évolution incompatible nécessite une nouvelle ADR qui remplace explicitement la précédente.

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
