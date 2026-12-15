# Migrations afree_purchase

Migrations réversibles du module Achats. Toutes les tables portent le préfixe `afreepurchase_` et ne créent aucune clé étrangère vers un autre module : les références au fournisseur (Partenaires) et aux produits (Catalogue) sont des UUID vérifiés par les contrats publics.
