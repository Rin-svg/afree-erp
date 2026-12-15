# afree_reporting

Module 10 d'Afree-ERP : **reporting et tableaux de bord**. Il calcule des indicateurs (KPI), produit des rapports prédéfinis exportables en CSV, gère des tableaux de bord personnalisables par rôle et envoie des alertes.

Le reporting ne lit **jamais** les tables des autres modules. Il se nourrit uniquement des événements qu'ils publient (ventes, facturation, stocks, RH) et garde ses propres tables de faits, préfixées `reporting_`.

## ⚠ Données fictives utilisées pour les tests

Au moment de ce travail, les modules sources (`afree_sales`, `afree_billing`, `afree_hr`) ne sont pas encore livrés, et `afree_inventory` ne publie pas encore les événements attendus. Pour pouvoir tester le module :

- les tests utilisent des **événements simulés** (`tests/Fixtures/Reporting/FakeSourceEvents.php`) qui suivent le format décrit dans [`docs/events.md`](docs/events.md) ;
- la disponibilité des modules sources est simulée (`tests/Fixtures/Reporting/FixedSourceAvailability.php`) ;
- la commande `php artisan afree:reporting:demo {organisation}` charge un petit jeu de **données de démonstration fictives** (clients « Client fictif A/B », articles « Article fictif 1/2 », identifiants `demo-…`). Elle n'est jamais lancée automatiquement.

**Pour la personne qui assemble :** quand les modules ventes, facturation, stocks et RH publieront leurs événements, il faudra vérifier que leurs noms et leurs champs correspondent au contrat de `docs/events.md`. Si un nom ou un champ diffère, il suffit d'adapter `module.json` (section `events.subscribes`) ou la classe d'ingestion concernée dans `src/Application/Ingestion/`. Rien d'autre ne dépend des données fictives.

## Ce que le module contient

| Élément | Où le trouver |
|---|---|
| Manifeste : permissions, menu, événements publiés et écoutés | `module.json` |
| Tables de faits, rapports, tableaux de bord, widgets, règles | `migrations/` |
| Lecture des événements (ingestion idempotente) | `src/Listeners/`, `src/Application/Ingestion/` |
| Indicateurs | `src/Application/Kpi/` |
| Rapports et export CSV | `src/Application/Reports/` |
| Tableaux de bord et widgets | `src/Application/Dashboards/` |
| Règles de notification | `src/Application/Notifications/`, `src/Notifications/` |
| API et page web | `routes/`, `src/Http/`, `resources/` |
| Données de démonstration | `src/Application/Demo/`, `src/Console/` |
| Contrat d'API | `docs/openapi.yaml` |

## Dépendances

- Obligatoire : `afree_base`.
- Les modules sources (`afree_sales`, `afree_billing`, `afree_inventory`, `afree_hr`) ne sont **pas** des dépendances : s'ils ne sont pas actifs, l'indicateur ou le rapport concerné affiche « Données indisponibles » au lieu d'une erreur.
- Ajout dans le socle (à valider par le chef de projet) : l'interface `Afree\Base\Contracts\Reporting\KpiProvider` et la classe `KpiValue`. Un module peut fournir ses propres indicateurs en taguant une classe avec `KpiProvider::TAG`.

## Indicateurs

| Code | Libellé | Source |
|---|---|---|
| `revenue` | Chiffre d'affaires HT | ventes |
| `orders_count` | Commandes validées | ventes |
| `payments_received` | Paiements reçus | facturation |
| `receivables` | Encours clients | facturation |
| `overdue_receivables` | Encours en retard | facturation |
| `stock_value` | Valeur du stock | stocks |
| `stock_outs` | Produits en rupture | stocks |
| `headcount` | Effectif | RH |

Les montants sont filtrés par devise (`XAF` par défaut) : on n'additionne jamais deux devises différentes.

## Rapports prédéfinis

| Code | Contenu | Source |
|---|---|---|
| `ventes_par_client` | CA HT et nombre de commandes par client | ventes |
| `ventes_par_produit` | Quantités et CA HT par produit | ventes |
| `factures_impayees` | Factures avec reste à payer | facturation |
| `mouvements_de_stock` | Entrées et sorties par produit | stocks |
| `effectifs_par_departement` | Nombre d'employés par département | RH |

Chaque exécution est enregistrée dans `reporting_report_runs` et publie `reporting.report_generated.v1`. L'export ne gère que le CSV (UTF-8 avec BOM, séparateur `;`, lisible par Excel). Le PDF n'est pas fait : un autre format renvoie 422.

## API

Toutes les routes sont sous `/api/v1/reporting` et demandent un jeton Sanctum, sauf `/health`.

| Méthode et chemin | Permission |
|---|---|
| `GET /kpis` | `reporting.dashboard.read` |
| `GET /reports` | `reporting.report.run` |
| `POST /reports/{code}/run` | `reporting.report.run` |
| `GET /reports/{code}/export?format=csv` | `reporting.export.run` |
| `GET /dashboards`, `GET /dashboards/{dashboard}` | `reporting.dashboard.read` |
| `POST /dashboards`, `PATCH/DELETE /dashboards/{dashboard}` | `reporting.dashboard.manage` |
| `POST /dashboards/{dashboard}/widgets`, `PATCH/DELETE …/widgets/{widget}` | `reporting.dashboard.manage` |
| `GET/POST /notification-rules`, `GET/PATCH/DELETE /notification-rules/{rule}` | `reporting.rule.manage` |

Filtres communs : `from`, `to` (format `AAAA-MM-JJ`, par défaut le mois en cours) et `currency`.

Tableaux de bord par rôle : un tableau peut viser un rôle (`role_code`) ou tout le monde (`null`). `GET /dashboards?mine=1` ne renvoie que ceux de l'utilisateur, en lisant ses rôles dans les tables du socle (`base_user_roles`, `base_roles`). Un seul tableau par défaut par rôle.

## Notifications

- `stock_below_threshold` : déclenchée par `inventory.stock_level_low.v1` quand la quantité disponible est sous le seuil de la règle (ou toujours, si la règle n'a pas de seuil).
- `invoice_overdue` : déclenchée par `billing.invoice_overdue.v1`.

L'alerte part par e-mail au destinataire de la règle, via le `NotificationSender` du socle.

## Page web

`/reporting` affiche les indicateurs du mois et la liste des rapports. Textes dans `resources/lang/fr` et `resources/lang/en` (clés `reporting::ui.*`).

## Tests

```bash
php artisan test --filter=Reporting
```
- Note d'intégration : vérification des routes et du contrôleur web sur la branche `feat/afree-reporting-module`.

