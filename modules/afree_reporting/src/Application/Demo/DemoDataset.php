<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Demo;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Reporting\Application\Ingestion\BillingFacts;
use Afree\Reporting\Application\Ingestion\HrFacts;
use Afree\Reporting\Application\Ingestion\SalesFacts;
use Afree\Reporting\Application\Ingestion\SourceEvents;
use Afree\Reporting\Application\Ingestion\StockFacts;
use DateTimeImmutable;

/**
 * DONNÉES FICTIVES de démonstration.
 *
 * Les modules ventes, facturation, stocks et RH ne sont pas encore livrés :
 * ce jeu simule les événements qu'ils publieront, pour montrer le module en
 * cours. Les identifiants de message commencent par « demo- ». Il n'est
 * jamais chargé automatiquement (ni migration, ni seeder) : seulement par
 * la commande afree:reporting:demo.
 */
final class DemoDataset
{
    public const string MESSAGE_PREFIX = 'demo-';

    public function __construct(
        private readonly SalesFacts $sales,
        private readonly BillingFacts $billing,
        private readonly StockFacts $stock,
        private readonly HrFacts $hr,
    ) {}

    /** @return int number of simulated events recorded */
    public function load(string $organizationId, DateTimeImmutable $today): int
    {
        $day = static fn (int $offset): string => $today->modify("-{$offset} days")->format('Y-m-d');
        $events = [
            [SourceEvents::ORDER_VALIDATED, 'order-1', [
                'order_id' => 'demo-order-1', 'order_number' => 'CMD-DEMO-0001',
                'customer_id' => 'demo-customer-1', 'customer_name' => 'Client fictif A',
                'currency' => 'XAF', 'validated_at' => $day(3),
                'lines' => [
                    ['product_id' => 'demo-product-1', 'product_name' => 'Article fictif 1', 'quantity' => '10', 'total_excl_tax' => '50000'],
                    ['product_id' => 'demo-product-2', 'product_name' => 'Article fictif 2', 'quantity' => '2', 'total_excl_tax' => '30000'],
                ],
            ]],
            [SourceEvents::ORDER_VALIDATED, 'order-2', [
                'order_id' => 'demo-order-2', 'order_number' => 'CMD-DEMO-0002',
                'customer_id' => 'demo-customer-2', 'customer_name' => 'Client fictif B',
                'currency' => 'XAF', 'validated_at' => $day(1),
                'lines' => [
                    ['product_id' => 'demo-product-1', 'product_name' => 'Article fictif 1', 'quantity' => '4', 'total_excl_tax' => '20000'],
                ],
            ]],
            [SourceEvents::INVOICE_GENERATED, 'invoice-1', [
                'invoice_id' => 'demo-invoice-1', 'invoice_number' => 'FAC-DEMO-0001',
                'customer_id' => 'demo-customer-1', 'customer_name' => 'Client fictif A',
                'issued_on' => $day(3), 'due_on' => $day(-27), 'total_incl_tax' => '96000', 'currency' => 'XAF',
            ]],
            [SourceEvents::INVOICE_GENERATED, 'invoice-2', [
                'invoice_id' => 'demo-invoice-2', 'invoice_number' => 'FAC-DEMO-0002',
                'customer_id' => 'demo-customer-2', 'customer_name' => 'Client fictif B',
                'issued_on' => $day(1), 'due_on' => $day(-29), 'total_incl_tax' => '24000', 'currency' => 'XAF',
            ]],
            [SourceEvents::PAYMENT_RECEIVED, 'payment-1', [
                'payment_id' => 'demo-payment-1', 'invoice_id' => 'demo-invoice-1', 'customer_id' => 'demo-customer-1',
                'amount' => '40000', 'currency' => 'XAF', 'received_on' => $day(1),
            ]],
            [SourceEvents::STOCK_MOVEMENT_RECORDED, 'movement-1', [
                'movement_id' => 'demo-movement-1', 'product_id' => 'demo-product-1', 'product_name' => 'Article fictif 1',
                'movement_type' => 'in', 'quantity' => '20', 'unit_cost' => '3000', 'currency' => 'XAF', 'occurred_at' => $day(5),
            ]],
            [SourceEvents::STOCK_MOVEMENT_RECORDED, 'movement-2', [
                'movement_id' => 'demo-movement-2', 'product_id' => 'demo-product-1', 'product_name' => 'Article fictif 1',
                'movement_type' => 'out', 'quantity' => '-14', 'unit_cost' => '3000', 'currency' => 'XAF', 'occurred_at' => $day(1),
            ]],
            [SourceEvents::STOCK_MOVEMENT_RECORDED, 'movement-3', [
                'movement_id' => 'demo-movement-3', 'product_id' => 'demo-product-2', 'product_name' => 'Article fictif 2',
                'movement_type' => 'out', 'quantity' => '-2', 'unit_cost' => '9000', 'currency' => 'XAF', 'occurred_at' => $day(3),
            ]],
            [SourceEvents::EMPLOYEE_CREATED, 'employee-1', [
                'employee_id' => 'demo-employee-1', 'department' => 'Ventes', 'hired_on' => $day(40),
            ]],
            [SourceEvents::EMPLOYEE_CREATED, 'employee-2', [
                'employee_id' => 'demo-employee-2', 'department' => 'Logistique', 'hired_on' => $day(20),
            ]],
        ];

        foreach ($events as [$name, $suffix, $payload]) {
            $this->record(new EventEnvelope(
                messageId: self::MESSAGE_PREFIX.$organizationId.'-'.$suffix,
                name: $name,
                version: SourceEvents::VERSION,
                organizationId: $organizationId,
                correlationId: null,
                occurredAt: $today,
                payload: $payload,
                attempt: 1,
            ));
        }

        return count($events);
    }

    private function record(EventEnvelope $event): void
    {
        match ($event->name) {
            SourceEvents::ORDER_VALIDATED => $this->sales->recordOrderValidated($event),
            SourceEvents::INVOICE_GENERATED => $this->billing->recordInvoiceGenerated($event),
            SourceEvents::PAYMENT_RECEIVED => $this->billing->recordPaymentReceived($event),
            SourceEvents::STOCK_MOVEMENT_RECORDED => $this->stock->recordMovement($event),
            SourceEvents::EMPLOYEE_CREATED => $this->hr->recordEmployeeCreated($event),
        };
    }
}
