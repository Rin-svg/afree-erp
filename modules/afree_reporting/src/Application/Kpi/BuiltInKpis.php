<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Kpi;

use Afree\Reporting\Domain\SourceModule;
use Afree\Reporting\Infrastructure\FactEmployee;
use Afree\Reporting\Infrastructure\FactInvoice;
use Afree\Reporting\Infrastructure\FactPayment;
use Afree\Reporting\Infrastructure\FactSale;
use Afree\Reporting\Infrastructure\FactStockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Indicateurs calculés par le reporting à partir de ses tables de faits
 * (jamais en lisant les tables des autres modules).
 * Les montants sont filtrés sur une seule devise.
 */
final class BuiltInKpis
{
    /**
     * code => [libellé, module source, unité ('currency' = la devise demandée)].
     *
     * @var array<string, array{0: string, 1: SourceModule, 2: string|null}>
     */
    public const array DEFINITIONS = [
        'revenue' => ['Chiffre d\'affaires HT', SourceModule::Sales, 'currency'],
        'orders_count' => ['Commandes validées', SourceModule::Sales, null],
        'payments_received' => ['Paiements reçus', SourceModule::Billing, 'currency'],
        'receivables' => ['Encours clients', SourceModule::Billing, 'currency'],
        'overdue_receivables' => ['Encours en retard', SourceModule::Billing, 'currency'],
        'stock_value' => ['Valeur du stock', SourceModule::Inventory, 'currency'],
        'stock_outs' => ['Produits en rupture', SourceModule::Inventory, null],
        'headcount' => ['Effectif', SourceModule::Hr, null],
    ];

    public function compute(string $code, Period $period, string $currency): string
    {
        return match ($code) {
            'revenue' => $this->money(
                FactSale::query()->where('currency', $currency)->whereBetween('occurred_on', [$period->fromDate(), $period->toDate()])->sum('amount_excl_tax'),
            ),
            'orders_count' => (string) FactSale::query()->whereBetween('occurred_on', [$period->fromDate(), $period->toDate()])->distinct()->count('order_id'),
            'payments_received' => $this->money(
                FactPayment::query()->where('currency', $currency)->whereBetween('received_on', [$period->fromDate(), $period->toDate()])->sum('amount'),
            ),
            'receivables' => $this->receivables($period, $currency, overdueOnly: false),
            'overdue_receivables' => $this->receivables($period, $currency, overdueOnly: true),
            'stock_value' => $this->money(
                FactStockMovement::query()
                    ->where('currency', $currency)
                    ->whereNotNull('unit_cost')
                    ->where('occurred_on', '<=', $period->toDate())
                    ->sum(DB::raw('quantity * unit_cost')),
            ),
            'stock_outs' => (string) FactStockMovement::query()
                ->toBase()
                ->select('product_id')
                ->where('occurred_on', '<=', $period->toDate())
                ->groupBy('product_id')
                ->havingRaw('SUM(quantity) <= 0')
                ->get()
                ->count(),
            'headcount' => (string) FactEmployee::query()->where('hired_on', '<=', $period->toDate())->count(),
            default => throw new \InvalidArgumentException("Indicateur [{$code}] inconnu."),
        };
    }

    /**
     * Reste à payer des factures émises jusqu'à la fin de la période.
     * Une facture est en retard si elle a été signalée en retard ou si son échéance est passée.
     */
    private function receivables(Period $period, string $currency, bool $overdueOnly): string
    {
        $paid = FactPayment::query()
            ->toBase()
            ->selectRaw('invoice_id, SUM(amount) AS paid')
            ->whereNotNull('invoice_id')
            ->where('received_on', '<=', $period->toDate())
            ->groupBy('invoice_id');

        $asOf = min($period->toDate(), Carbon::today()->toDateString());

        $remaining = 'reporting_fact_invoices.total_incl_tax - COALESCE(payments.paid, 0)';

        $total = FactInvoice::query()
            ->leftJoinSub($paid, 'payments', 'payments.invoice_id', '=', 'reporting_fact_invoices.invoice_id')
            ->where('reporting_fact_invoices.currency', $currency)
            ->where('reporting_fact_invoices.issued_on', '<=', $period->toDate())
            ->when($overdueOnly, static fn (Builder $query): Builder => $query->where(
                static fn (Builder $overdue): Builder => $overdue
                    ->where('reporting_fact_invoices.is_overdue', true)
                    ->orWhere('reporting_fact_invoices.due_on', '<', $asOf),
            ))
            ->sum(DB::raw("CASE WHEN {$remaining} > 0 THEN {$remaining} ELSE 0 END"));

        return $this->money($total);
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
