<?php

declare(strict_types=1);

namespace Database\Seeders;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Afree\Billing\Domain\BillingOrderStatus;
use Afree\Billing\Infrastructure\BillingOrder;
use Afree\Billing\Infrastructure\BillingOrderLine;
use Afree\Billing\Infrastructure\BillingReceipt;
use Afree\Catalog\Infrastructure\Category;
use Afree\Catalog\Infrastructure\Product;
use Afree\Catalog\Infrastructure\TaxRate;
use Afree\Catalog\Infrastructure\Unit;
use Afree\Crm\Infrastructure\Lead;
use Afree\Crm\Infrastructure\Opportunity;
use Afree\Hr\Infrastructure\Employee;
use Afree\Hr\Infrastructure\LeaveType;
use Afree\Inventory\Infrastructure\Models\StockLevel;
use Afree\Inventory\Infrastructure\Models\StockMovement;
use Afree\Inventory\Infrastructure\Warehouse;
use Afree\Org\Infrastructure\Department;
use Afree\Org\Infrastructure\Site;
use Afree\Org\Infrastructure\Team;
use Afree\Partners\Infrastructure\Address;
use Afree\Partners\Infrastructure\Contact;
use Afree\Partners\Infrastructure\Partner;
use Afree\Sales\Domain\SalesOrderStatus;
use Afree\Sales\Domain\SalesQuoteStatus;
use Afree\Sales\Infrastructure\Delivery;
use Afree\Sales\Infrastructure\DeliveryLine;
use Afree\Sales\Infrastructure\Quote;
use Afree\Sales\Infrastructure\QuoteLine;
use Afree\Sales\Infrastructure\SalesOrder;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Afree\Service\Infrastructure\Intervention;
use Illuminate\Database\Seeder;

final class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $orgId = '9e41745e-e779-4300-91a2-4cd7210895f0';
        $context = app(OrganizationContext::class);
        $context->set($orgId);

        // Unités, taxes, catégorie
        $unit = Unit::query()->firstOrCreate(['code' => 'PCS'], [
            'name' => 'Pièce',
            'symbol' => 'pcs',
            'decimals' => 0,
        ]);
        $tax = TaxRate::query()->firstOrCreate(['code' => 'TVA19'], [
            'name' => 'TVA 19,25%',
            'rate' => 0.1925,
            'is_default' => true,
        ]);
        $category = Category::query()->firstOrCreate(['name' => 'Articles de démonstration'], []);

        $product = Product::query()->firstOrCreate(['sku' => 'DEMO-001'], [
            'name' => 'Article de démonstration 1',
            'description' => 'Article fictif pour vérifier les modules.',
            'type' => 'product',
            'status' => 'active',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'tax_rate_id' => $tax->id,
            'sale_price' => 5000,
            'cost_price' => 3000,
            'currency' => 'XAF',
        ]);
        $product2 = Product::query()->firstOrCreate(['sku' => 'DEMO-002'], [
            'name' => 'Article de démonstration 2',
            'description' => 'Second article fictif.',
            'type' => 'product',
            'status' => 'active',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'tax_rate_id' => $tax->id,
            'sale_price' => 9000,
            'cost_price' => 6000,
            'currency' => 'XAF',
        ]);

        // Organisation
        $site = Site::query()->firstOrCreate(['code' => 'SIEGE'], [
            'name' => 'Siège',
            'address' => 'Douala',
            'city' => 'Douala',
            'country_code' => 'CM',
            'is_headquarters' => true,
            'is_active' => true,
        ]);
        $department = Department::query()->firstOrCreate(['code' => 'COMM'], [
            'name' => 'Commercial',
            'site_id' => $site->id,
            'is_active' => true,
        ]);
        $team = Team::query()->firstOrCreate(['code' => 'VENTES'], [
            'name' => 'Équipe ventes',
            'department_id' => $department->id,
            'is_active' => true,
        ]);

        // Partenaires
        $partner = Partner::query()->firstOrCreate(['name' => 'Client fictif A'], [
            'is_customer' => true,
            'is_supplier' => false,
            'email' => 'clienta@example.com',
            'phone' => '690000001',
            'status' => 'active',
        ]);
        Contact::query()->firstOrCreate(['partner_id' => $partner->id, 'email' => 'contacta@example.com'], [
            'first_name' => 'Contact',
            'last_name' => 'A',
            'is_primary' => true,
        ]);
        Address::query()->firstOrCreate(['partner_id' => $partner->id, 'type' => 'billing'], [
            'line1' => 'Rue de la démo',
            'city' => 'Douala',
            'country' => 'CM',
            'is_default' => true,
        ]);
        $supplier = Partner::query()->firstOrCreate(['name' => 'Fournisseur fictif'], [
            'is_customer' => false,
            'is_supplier' => true,
            'email' => 'fournisseur@example.com',
            'status' => 'active',
        ]);

        // Inventaire
        $warehouse = Warehouse::query()->firstOrCreate(['code' => 'PRINC'], [
            'name' => 'Entrepôt principal',
            'address' => 'Douala',
            'is_default' => true,
        ]);
        StockLevel::query()->updateOrCreate(
            ['product_id' => $product->id, 'warehouse_id' => $warehouse->id],
            ['quantity_on_hand' => 100, 'quantity_reserved' => 0]
        );
        StockLevel::query()->updateOrCreate(
            ['product_id' => $product2->id, 'warehouse_id' => $warehouse->id],
            ['quantity_on_hand' => 50, 'quantity_reserved' => 0]
        );
        StockMovement::query()->firstOrCreate(['product_id' => $product->id, 'warehouse_id' => $warehouse->id, 'type' => 'in'], [
            'quantity_delta' => 100,
            'source_type' => 'demo',
        ]);

        // CRM
        $lead = Lead::query()->firstOrCreate(['name' => 'Prospect fictif'], [
            'company_name' => 'Client fictif A',
            'email' => 'prospect@example.com',
            'source' => 'web',
            'status' => 'new',
            'partner_id' => $partner->id,
        ]);
        Opportunity::query()->firstOrCreate(['title' => 'Opportunité démo'], [
            'lead_id' => $lead->id,
            'partner_id' => $partner->id,
            'stage' => 'prospecting',
            'amount' => 100000,
            'currency' => 'XAF',
            'probability' => 30,
        ]);

        // Ventes
        $quote = Quote::query()->firstOrCreate(['number' => 'DEVIS-DEMO-001'], [
            'customer_id' => $partner->id,
            'customer_name' => $partner->name,
            'status' => SalesQuoteStatus::Draft->value,
            'currency' => 'XAF',
            'subtotal' => 5000,
            'tax_total' => 962.50,
            'total' => 5962.50,
        ]);
        QuoteLine::query()->firstOrCreate(['quote_id' => $quote->id, 'product_id' => $product->id], [
            'sku' => $product->sku,
            'name' => $product->name,
            'unit_id' => $unit->id,
            'is_storable' => true,
            'quantity' => 1,
            'unit_price' => 5000,
            'tax_rate' => 0.1925,
            'total_excl_tax' => 5000,
            'total_tax' => 962.50,
            'total_incl_tax' => 5962.50,
        ]);

        $order = SalesOrder::query()->firstOrCreate(['number' => 'CMD-DEMO-001'], [
            'customer_id' => $partner->id,
            'customer_name' => $partner->name,
            'status' => SalesOrderStatus::Validated->value,
            'stock_status' => 'not_required',
            'currency' => 'XAF',
            'subtotal' => 5000,
            'tax_total' => 962.50,
            'total' => 5962.50,
            'validated_at' => now(),
        ]);
        $orderLine = SalesOrderLine::query()->firstOrCreate(['order_id' => $order->id, 'product_id' => $product->id], [
            'sku' => $product->sku,
            'name' => $product->name,
            'unit_id' => $unit->id,
            'warehouse_id' => $warehouse->id,
            'is_storable' => true,
            'quantity' => 1,
            'delivered_quantity' => 0,
            'unit_price' => 5000,
            'tax_rate' => 0.1925,
            'total_excl_tax' => 5000,
            'total_tax' => 962.50,
            'total_incl_tax' => 5962.50,
            'reservation_status' => 'none',
        ]);

        $delivery = Delivery::query()->firstOrCreate(['number' => 'LIV-DEMO-001'], [
            'order_id' => $order->id,
            'delivered_at' => now(),
            'note' => 'Livraison de démonstration',
        ]);
        DeliveryLine::query()->firstOrCreate(['delivery_id' => $delivery->id, 'order_line_id' => $orderLine->id], [
            'quantity' => 1,
        ]);

        // Facturation
        $billingOrder = BillingOrder::query()->firstOrCreate(['number' => 'BC-DEMO-001'], [
            'supplier_id' => $supplier->id,
            'status' => BillingOrderStatus::Draft->value,
            'currency' => 'XAF',
            'total' => 3000,
        ]);
        BillingOrderLine::query()->firstOrCreate(['order_id' => $billingOrder->id, 'product_id' => $product->id], [
            'sku' => $product->sku,
            'name' => $product->name,
            'unit_id' => $unit->id,
            'unit_price' => 3000,
            'quantity' => 1,
            'line_total' => 3000,
        ]);
        BillingReceipt::query()->firstOrCreate(['number' => 'REC-DEMO-001'], [
            'order_id' => $billingOrder->id,
            'received_at' => now(),
            'note' => 'Réception de démonstration',
        ]);

        // Services
        $adminUser = User::query()->first();
        Intervention::query()->firstOrCreate(['title' => 'Intervention de démonstration'], [
            'partner_id' => $partner->id,
            'technician_id' => null,
            'created_by_user_id' => $adminUser->id,
            'description' => 'Intervention fictive pour vérifier le module.',
            'status' => 'planned',
            'scheduled_at' => now()->addDays(2),
        ]);

        // RH
        foreach ([
            ['code' => 'ANNUAL', 'name' => 'Congé annuel', 'annual_allowance' => 18, 'is_paid' => true, 'is_active' => true],
            ['code' => 'SICK', 'name' => 'Congé maladie', 'annual_allowance' => null, 'is_paid' => true, 'is_active' => true],
            ['code' => 'UNPAID', 'name' => 'Congé sans solde', 'annual_allowance' => null, 'is_paid' => false, 'is_active' => true],
        ] as $type) {
            LeaveType::query()->firstOrCreate(['code' => $type['code']], $type);
        }
        Employee::query()->firstOrCreate(['matricule' => 'EMP-DEMO-001'], [
            'first_name' => 'Employé',
            'last_name' => 'Démo',
            'email' => 'employe.demo@example.com',
            'job_title' => 'Commercial',
            'department' => 'Commercial',
            'hire_date' => now()->subMonths(3)->toDateString(),
            'contract_type' => 'cdi',
            'status' => 'active',
        ]);

        $this->command?->info('Données de base créées.');
    }
}
