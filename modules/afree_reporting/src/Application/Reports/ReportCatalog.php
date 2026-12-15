<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Reports;

use Afree\Reporting\Application\Kpi\Period;
use Afree\Reporting\Application\SourceAvailability;
use Afree\Reporting\Domain\ReportNotFound;
use Afree\Reporting\Domain\SourceModule;
use Afree\Reporting\Infrastructure\FactEmployee;
use Afree\Reporting\Infrastructure\FactInvoice;
use Afree\Reporting\Infrastructure\FactPayment;
use Afree\Reporting\Infrastructure\FactSale;
use Afree\Reporting\Infrastructure\FactStockMovement;
use Afree\Reporting\Infrastructure\ReportDefinition;
use Illuminate\Support\Facades\DB;

/**
 * Calcul des rapports prédéfinis (table reporting_report_definitions).
 * Chaque rapport ne lit que les tables de faits du reporting.
 */
final class ReportCatalog
{
    public function __construct(
        private readonly SourceAvailability $sources,
    ) {}

    /** @return list<ReportDefinition> */
    public function definitions(): array
    {
        return ReportDefinition::query()->orderBy('name')->get()->all();
    }

    public function definition(string $code): ReportDefinition
    {
        /** @var ReportDefinition|null $definition */
        $definition = ReportDefinition::query()->find($code);

        return $definition ?? throw ReportNotFound::withCode($code);
    }

    public function exists(string $code): bool
    {
        return ReportDefinition::query()->whereKey($code)->exists();
    }

    public function run(string $code, Period $period, string $currency): ReportResult
    {
        $definition = $this->definition($code);
        $columns = $this->columns($code);
        $source = SourceModule::tryFrom($definition->source_module);

        if ($source !== null && ! $this->sources->isAvailable($source)) {
            return new ReportResult($code, $definition->name, $period, $columns, [], available: false);
        }

        return new ReportResult($code, $definition->name, $period, $columns, $this->rows($code, $period, $currency), available: true);
    }

    /** @return list<array{key: string, label: string}> */
    private function columns(string $code): array
    {
        $columns = match ($code) {
            'ventes_par_client' => ['customer_name' => 'Client', 'orders' => 'Commandes', 'amount_excl_tax' => 'Montant HT'],
            'ventes_par_produit' => ['product_name' => 'Produit', 'quantity' => 'Quantité', 'amount_excl_tax' => 'Montant HT'],
            'factures_impayees' => [
                'invoice_number' => 'Facture', 'customer_name' => 'Client', 'due_on' => 'Échéance',
                'total_incl_tax' => 'Total TTC', 'paid' => 'Payé', 'remaining' => 'Reste à payer', 'is_overdue' => 'En retard',
            ],
            'mouvements_de_stock' => ['product_name' => 'Produit', 'entries' => 'Entrées', 'exits' => 'Sorties', 'net' => 'Variation nette'],
            'effectifs_par_departement' => ['department' => 'Département', 'headcount' => 'Effectif'],
            default => throw ReportNotFound::withCode($code),
        };

        $list = [];
        foreach ($columns as $key => $label) {
            $list[] = ['key' => $key, 'label' => $label];
        }

        return $list;
    }

    /** @return list<array<string, string|int|bool|null>> */
    private function rows(string $code, Period $period, string $currency): array
    {
        $rows = match ($code) {
            'ventes_par_client' => FactSale::query()
                ->toBase()
                ->selectRaw('customer_name, COUNT(DISTINCT order_id) AS orders, SUM(amount_excl_tax) AS amount_excl_tax')
                ->where('currency', $currency)
                ->whereBetween('occurred_on', [$period->fromDate(), $period->toDate()])
                ->groupBy('customer_name')
                ->orderByDesc('amount_excl_tax')
                ->get()
                ->map(static fn (object $row): array => [
                    'customer_name' => (string) $row->customer_name,
                    'orders' => (int) $row->orders,
                    'amount_excl_tax' => self::money($row->amount_excl_tax),
                ]),
            'ventes_par_produit' => FactSale::query()
                ->toBase()
                ->selectRaw('product_name, SUM(quantity) AS quantity, SUM(amount_excl_tax) AS amount_excl_tax')
                ->where('currency', $currency)
                ->whereBetween('occurred_on', [$period->fromDate(), $period->toDate()])
                ->groupBy('product_name')
                ->orderByDesc('amount_excl_tax')
                ->get()
                ->map(static fn (object $row): array => [
                    'product_name' => (string) $row->product_name,
                    'quantity' => self::quantity($row->quantity),
                    'amount_excl_tax' => self::money($row->amount_excl_tax),
                ]),
            'factures_impayees' => $this->unpaidInvoices($period, $currency),
            'mouvements_de_stock' => FactStockMovement::query()
                ->toBase()
                ->selectRaw('product_name, SUM(CASE WHEN quantity > 0 THEN quantity ELSE 0 END) AS entries, SUM(CASE WHEN quantity < 0 THEN -quantity ELSE 0 END) AS exits, SUM(quantity) AS net')
                ->whereBetween('occurred_on', [$period->fromDate(), $period->toDate()])
                ->groupBy('product_name')
                ->orderBy('product_name')
                ->get()
                ->map(static fn (object $row): array => [
                    'product_name' => (string) $row->product_name,
                    'entries' => self::quantity($row->entries),
                    'exits' => self::quantity($row->exits),
                    'net' => self::quantity($row->net),
                ]),
            'effectifs_par_departement' => FactEmployee::query()
                ->toBase()
                ->selectRaw("COALESCE(department, 'Sans département') AS department, COUNT(*) AS headcount")
                ->where('hired_on', '<=', $period->toDate())
                ->groupBy(DB::raw("COALESCE(department, 'Sans département')"))
                ->orderBy('department')
                ->get()
                ->map(static fn (object $row): array => [
                    'department' => (string) $row->department,
                    'headcount' => (int) $row->headcount,
                ]),
            default => throw ReportNotFound::withCode($code),
        };

        return array_values($rows->all());
    }

    /** @return \Illuminate\Support\Collection<int, array<string, string|bool>> */
    private function unpaidInvoices(Period $period, string $currency): \Illuminate\Support\Collection
    {
        $paid = FactPayment::query()
            ->toBase()
            ->selectRaw('invoice_id, SUM(amount) AS paid')
            ->whereNotNull('invoice_id')
            ->where('received_on', '<=', $period->toDate())
            ->groupBy('invoice_id');

        $today = min($period->toDate(), now()->toDateString());

        return FactInvoice::query()
            ->toBase()
            ->leftJoinSub($paid, 'payments', 'payments.invoice_id', '=', 'reporting_fact_invoices.invoice_id')
            ->select([
                'reporting_fact_invoices.invoice_number',
                'reporting_fact_invoices.customer_name',
                'reporting_fact_invoices.due_on',
                'reporting_fact_invoices.total_incl_tax',
                'reporting_fact_invoices.is_overdue',
                DB::raw('COALESCE(payments.paid, 0) AS paid'),
            ])
            ->where('reporting_fact_invoices.currency', $currency)
            ->where('reporting_fact_invoices.issued_on', '<=', $period->toDate())
            ->whereRaw('reporting_fact_invoices.total_incl_tax - COALESCE(payments.paid, 0) > 0')
            ->orderBy('reporting_fact_invoices.due_on')
            ->get()
            ->map(static fn (object $row): array => [
                'invoice_number' => (string) $row->invoice_number,
                'customer_name' => (string) $row->customer_name,
                'due_on' => substr((string) $row->due_on, 0, 10),
                'total_incl_tax' => self::money($row->total_incl_tax),
                'paid' => self::money($row->paid),
                'remaining' => self::money((float) $row->total_incl_tax - (float) $row->paid),
                'is_overdue' => (bool) $row->is_overdue || substr((string) $row->due_on, 0, 10) < $today,
            ]);
    }

    private static function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private static function quantity(mixed $value): string
    {
        return number_format((float) $value, 3, '.', '');
    }
}
