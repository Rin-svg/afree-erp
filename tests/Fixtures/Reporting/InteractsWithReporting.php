<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reporting;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Events\IntegrationEvent;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Afree\Reporting\Application\SourceAvailability;
use Afree\Reporting\ReportingServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Outils communs aux tests du module 10.
 *
 * Toutes les données créées ici sont FICTIVES : les modules sources ne
 * sont pas encore livrés, leurs événements sont simulés.
 */
trait InteractsWithReporting
{
    public const array ALL_PERMISSIONS = [
        'reporting.dashboard.read', 'reporting.dashboard.manage',
        'reporting.report.run', 'reporting.export.run', 'reporting.rule.manage',
    ];

    /** Période des données fictives de seedSampleData(). */
    public const string FROM = '2026-11-01';

    public const string TO = '2026-11-30';

    private function activateReporting(?SourceAvailability $sources = null): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_reporting'])->assertSuccessful();
        $this->app->register(ReportingServiceProvider::class);
        $this->app->instance(SourceAvailability::class, $sources ?? FixedSourceAvailability::all());
    }

    private function createOrganization(string $name = 'Organisation fictive'): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    /** @param list<string> $permissions */
    private function userIn(string $organization, array $permissions, ?string $roleCode = null): User
    {
        $user = User::query()->create([
            'organization_id' => $organization,
            'name' => 'Utilisateur fictif',
            'email' => 'user.'.Str::lower(Str::random(10)).'@example.test',
            'password' => 'a-long-passphrase',
        ]);

        if ($permissions !== []) {
            $roles = $this->app->make(RoleManager::class);
            $roles->assign($user, $roles->createRole(
                $organization,
                $roleCode ?? 'role_'.Str::lower(Str::random(6)),
                'Rôle',
                $permissions,
            ));
        }

        $this->forgetAuthentication();

        return $user;
    }

    /** @param list<string> $permissions */
    private function tokenFor(string $organization, array $permissions, ?string $roleCode = null): string
    {
        $user = $this->userIn($organization, $permissions, $roleCode);

        return $user->createToken('test', $permissions === [] ? ['*'] : $permissions)->plainTextToken;
    }

    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }

    /**
     * Publie des événements simulés dans l'outbox de l'organisation, puis
     * lance le relais : c'est le même chemin qu'en production.
     */
    private function deliver(string $organization, IntegrationEvent ...$events): void
    {
        $publisher = $this->app->make(EventPublisher::class);
        $this->app->make(OrganizationContext::class)->runAs($organization, static function () use ($publisher, $events): void {
            foreach ($events as $event) {
                $publisher->publish($event);
            }
        });

        $this->artisan('afree:outbox:relay')->assertSuccessful();
    }

    /**
     * Jeu de DONNÉES FICTIVES de novembre 2026 (montants en XAF), avec les
     * résultats attendus :
     *  - chiffre d'affaires HT : 100 000 (une commande en EUR et une d'octobre sont exclues) ;
     *  - paiements reçus : 40 000 ; encours : 80 000 ; encours en retard : 56 000 ;
     *  - valeur du stock : 18 000 ; produits en rupture : 1 ; effectif : 2.
     */
    private function seedSampleData(string $organization): void
    {
        $this->deliver(
            $organization,
            new SimulatedOrderValidated([
                'order_id' => 'order-a', 'order_number' => 'CMD-0001', 'customer_id' => 'customer-a',
                'customer_name' => 'Client fictif A', 'currency' => 'XAF', 'validated_at' => '2026-11-05',
                'lines' => [
                    ['product_id' => 'product-1', 'product_name' => 'Article fictif 1', 'quantity' => '10', 'total_excl_tax' => '50000'],
                    ['product_id' => 'product-2', 'product_name' => 'Article fictif 2', 'quantity' => '2', 'total_excl_tax' => '30000'],
                ],
            ]),
            new SimulatedOrderValidated([
                'order_id' => 'order-b', 'order_number' => 'CMD-0002', 'customer_id' => 'customer-b',
                'customer_name' => 'Client fictif B', 'currency' => 'XAF', 'validated_at' => '2026-11-20',
                'lines' => [['product_id' => 'product-1', 'product_name' => 'Article fictif 1', 'quantity' => '4', 'total_excl_tax' => '20000']],
            ]),
            new SimulatedOrderValidated([
                'order_id' => 'order-c', 'order_number' => 'CMD-0003', 'customer_name' => 'Client fictif C',
                'currency' => 'EUR', 'validated_at' => '2026-11-21',
                'lines' => [['product_name' => 'Article fictif 1', 'quantity' => '1', 'total_excl_tax' => '100']],
            ]),
            new SimulatedOrderValidated([
                'order_id' => 'order-old', 'order_number' => 'CMD-0000', 'customer_name' => 'Client fictif A',
                'currency' => 'XAF', 'validated_at' => '2026-10-15',
                'lines' => [['product_name' => 'Article fictif 1', 'quantity' => '1', 'total_excl_tax' => '99999']],
            ]),
            new SimulatedInvoiceGenerated([
                'invoice_id' => 'invoice-1', 'invoice_number' => 'FAC-0001', 'customer_id' => 'customer-a',
                'customer_name' => 'Client fictif A', 'issued_on' => '2026-11-05', 'due_on' => '2026-11-20',
                'total_incl_tax' => '96000', 'currency' => 'XAF',
            ]),
            new SimulatedInvoiceGenerated([
                'invoice_id' => 'invoice-2', 'invoice_number' => 'FAC-0002', 'customer_id' => 'customer-b',
                'customer_name' => 'Client fictif B', 'issued_on' => '2026-11-20', 'due_on' => '2026-12-31',
                'total_incl_tax' => '24000', 'currency' => 'XAF',
            ]),
            new SimulatedPaymentReceived([
                'payment_id' => 'payment-1', 'invoice_id' => 'invoice-1', 'customer_id' => 'customer-a',
                'amount' => '40000', 'currency' => 'XAF', 'received_on' => '2026-11-25',
            ]),
            new SimulatedStockMovementRecorded([
                'movement_id' => 'movement-1', 'product_id' => 'product-1', 'product_name' => 'Article fictif 1',
                'movement_type' => 'in', 'quantity' => '20', 'unit_cost' => '3000', 'currency' => 'XAF', 'occurred_at' => '2026-11-01',
            ]),
            new SimulatedStockMovementRecorded([
                'movement_id' => 'movement-2', 'product_id' => 'product-1', 'product_name' => 'Article fictif 1',
                'movement_type' => 'out', 'quantity' => '-14', 'unit_cost' => '3000', 'currency' => 'XAF', 'occurred_at' => '2026-11-20',
            ]),
            new SimulatedStockMovementRecorded([
                'movement_id' => 'movement-3', 'product_id' => 'product-2', 'product_name' => 'Article fictif 2',
                'movement_type' => 'in', 'quantity' => '2', 'unit_cost' => '9000', 'currency' => 'XAF', 'occurred_at' => '2026-11-02',
            ]),
            new SimulatedStockMovementRecorded([
                'movement_id' => 'movement-4', 'product_id' => 'product-2', 'product_name' => 'Article fictif 2',
                'movement_type' => 'out', 'quantity' => '-2', 'unit_cost' => '9000', 'currency' => 'XAF', 'occurred_at' => '2026-11-05',
            ]),
            new SimulatedEmployeeCreated(['employee_id' => 'employee-1', 'department' => 'Ventes', 'hired_on' => '2026-10-01']),
            new SimulatedEmployeeCreated(['employee_id' => 'employee-2', 'department' => 'Logistique', 'hired_on' => '2026-11-10']),
            new SimulatedEmployeeCreated(['employee_id' => 'employee-3', 'department' => 'Ventes', 'hired_on' => '2026-12-05']),
        );
    }

    private function period(): string
    {
        return 'from='.self::FROM.'&to='.self::TO;
    }
}
