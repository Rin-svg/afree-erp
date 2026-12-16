# Contrat des événements consommés par le reporting

Le reporting écoute les événements ci-dessous. Les modules producteurs n'existent pas encore (ou ne les publient pas encore) : ce document est donc **le contrat attendu**. Les tests utilisent des événements fictifs qui respectent exactement ce format.

Règles communes :

- version `1` pour tous (clé d'écoute `<nom>.v1`) ;
- l'organisation est celle de l'enveloppe (`organization_id`) ;
- les montants et quantités sont des nombres décimaux envoyés en texte (`"1250.50"`) ;
- les dates sont au format `AAAA-MM-JJ` (une date-heure ISO 8601 est aussi acceptée) ;
- un champ marqué « optionnel » peut être absent ou `null`.

Un événement mal formé est refusé (`InvalidEventPayload`) et reste dans l'outbox pour être rejoué après correction.

## sales.order_validated (module ventes)

| Champ | Type | Obligatoire |
|---|---|---|
| `order_id` | texte | oui |
| `order_number` | texte | oui |
| `customer_id` | texte | optionnel |
| `customer_name` | texte | oui |
| `currency` | code ISO 4217 | oui |
| `validated_at` | date | oui |
| `lines` | liste | oui |
| `lines[].product_id` | texte | optionnel |
| `lines[].product_name` | texte | oui |
| `lines[].quantity` | décimal | oui |
| `lines[].total_excl_tax` | décimal (montant HT de la ligne) | oui |

## billing.invoice_generated (module facturation)

| Champ | Type | Obligatoire |
|---|---|---|
| `invoice_id` | texte | oui |
| `invoice_number` | texte | oui |
| `customer_id` | texte | optionnel |
| `customer_name` | texte | oui |
| `issued_on` | date | oui |
| `due_on` | date | oui |
| `total_incl_tax` | décimal | oui |
| `currency` | code ISO 4217 | oui |

## billing.payment_received (module facturation)

| Champ | Type | Obligatoire |
|---|---|---|
| `payment_id` | texte | oui |
| `invoice_id` | texte | optionnel |
| `customer_id` | texte | optionnel |
| `amount` | décimal | oui |
| `currency` | code ISO 4217 | oui |
| `received_on` | date | oui |

## billing.invoice_overdue (module facturation)

| Champ | Type | Obligatoire |
|---|---|---|
| `invoice_id` | texte | oui |
| `invoice_number` | texte | oui (texte de l'alerte) |
| `customer_name` | texte | oui (texte de l'alerte) |
| `amount_due` | décimal | oui (texte de l'alerte) |
| `currency` | code ISO 4217 | oui |
| `due_on` | date | oui |

## inventory.stock_movement_recorded (module stocks)

| Champ | Type | Obligatoire |
|---|---|---|
| `movement_id` | texte | oui |
| `product_id` | texte | oui |
| `product_name` | texte | oui |
| `warehouse_id` | texte | optionnel |
| `movement_type` | `in`, `out`, `transfer` ou `adjustment` | oui |
| `quantity` | décimal **signé** (négatif pour une sortie) | oui |
| `unit_cost` | décimal | optionnel |
| `currency` | code ISO 4217 | oui si `unit_cost` est présent |
| `occurred_at` | date | oui |

## inventory.stock_level_low (module stocks)

| Champ | Type | Obligatoire |
|---|---|---|
| `product_name` | texte | oui |
| `available_quantity` | décimal | oui |

## hr.employee_created (module RH)

| Champ | Type | Obligatoire |
|---|---|---|
| `employee_id` | texte | oui |
| `department` | texte | optionnel |
| `hired_on` | date | oui |

## Événement publié par le reporting

### reporting.report_generated.v1

Publié à chaque exécution réussie d'un rapport.

| Champ | Type |
|---|---|
| `run_id` | uuid |
| `report_code` | texte |
| `format` | `json` ou `csv` |
| `row_count` | entier |
| `requested_by` | uuid ou `null` |
