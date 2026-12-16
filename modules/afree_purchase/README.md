# Module `afree_purchase` — Achats et approvisionnements

Gestion des commandes fournisseurs, circuits d'approbation par seuil, réceptions partielles/complètes et suggestions de réapprovisionnement.

## Cycle de vie d'une commande d'achat

```mermaid
stateDiagram-v2
    [*] --> draft : Création
    draft --> pending_approval : Soumission (montant >= seuil)
    draft --> approved : Soumission (montant < seuil)
    pending_approval --> approved : Approbation (approbateur != auteur)
    pending_approval --> rejected : Rejet
    approved --> partially_received : Réception partielle
    approved --> received : Réception complète
    partially_received --> received : Réception finale
    draft --> cancelled : Annulation
    pending_approval --> cancelled : Annulation
    approved --> cancelled : Annulation
    ```