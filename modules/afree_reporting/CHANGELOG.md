# Changelog

Toutes les évolutions notables du module `afree_reporting` sont consignées ici.

## [Non publié]

### Ajouté
- Ajout des utilitaires de filtrage de devises/périodes, disponibilité KPI, résumé, export CSV, règles de seuil, payloads de notification, horodatage et contrôle de santé.
- Vérification de la route web /reporting et du contrôleur ReportingWebController
- Squelette du module et enregistrement comme paquet Composer local.
- Manifeste : permissions `reporting.*`, section de menu, événements publiés et écoutés.
- Contrat `KpiProvider` et `KpiValue` dans le socle pour que chaque module puisse fournir ses indicateurs.
- Tables de faits alimentées par les événements (ventes, factures, paiements, mouvements de stock, employés).
- Tables des rapports exécutés, des définitions de rapports, des tableaux de bord, des widgets et des règles de notification.
- Ingestion idempotente des événements des modules ventes, facturation, stocks et RH.
- Indicateurs : chiffre d'affaires, commandes, paiements, encours, encours en retard, valeur du stock, ruptures, effectif.
- « Données indisponibles » quand le module source n'est pas actif.
- Rapports prédéfinis, historique des exécutions et événement `reporting.report_generated.v1`.
- Export CSV des rapports.
- Tableaux de bord personnalisables par rôle et widgets (indicateur ou rapport).
- Règles de notification (stock sous le seuil, facture en retard) envoyées par e-mail.
- API sous `/api/v1/reporting` et contrat OpenAPI.
- Page web `/reporting`.
- Commande `afree:reporting:demo` qui charge des données fictives de démonstration.
- Tests avec des événements simulés (données fictives, voir le README).
