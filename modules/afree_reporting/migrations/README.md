# Migrations du module afree_reporting

Toutes les tables commencent par `reporting_`. Aucune migration ne touche une table d'un autre module.

| Fichier | Table | Rôle |
|---|---|---|
| 000001 | `reporting_fact_sales` | Lignes de commandes validées |
| 000002 | `reporting_fact_invoices` | Factures émises |
| 000003 | `reporting_fact_payments` | Paiements reçus |
| 000004 | `reporting_fact_stock_movements` | Mouvements de stock |
| 000005 | `reporting_fact_employees` | Employés (effectifs) |
| 000006 | `reporting_report_runs` | Historique des rapports lancés |
| 000007 | `reporting_report_definitions` | Rapports prédéfinis |
| 000008 | `reporting_dashboards` | Tableaux de bord |
| 000009 | `reporting_widgets` | Widgets d'un tableau de bord |
| 000010 | `reporting_notification_rules` | Règles de notification |

Les tables de faits sont remplies **uniquement** par les événements des autres modules.
Chaque migration a sa méthode `down()` et peut être annulée.
