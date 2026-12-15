<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Testing\NotificationSenderFake;
use Afree\Base\Identity\User;
use Afree\Reporting\Notifications\ReportingAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Reporting\InteractsWithReporting;
use Tests\Fixtures\Reporting\SimulatedInvoiceOverdue;
use Tests\Fixtures\Reporting\SimulatedStockLevelLow;
use Tests\TestCase;

/**
 * Module 10 : règles de notification (stock bas, facture en retard).
 * DONNÉES FICTIVES : les alertes viennent d'événements simulés.
 */
final class ReportingNotificationRulesTest extends TestCase
{
    use InteractsWithReporting;
    use RefreshDatabase;

    private string $acme;

    private string $admin;

    private User $recipient;

    private NotificationSenderFake $notifications;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateReporting();
        $this->notifications = NotificationSenderFake::install($this->app);
        $this->acme = $this->createOrganization('Acme');
        $this->admin = $this->tokenFor($this->acme, ['reporting.rule.manage']);
        $this->recipient = $this->userIn($this->acme, []);
    }

    public function test_a_rule_is_created_listed_updated_and_deleted(): void
    {
        $id = $this->createRule(['name' => 'Stock bas', 'type' => 'stock_below_threshold', 'threshold' => 5]);

        $this->withToken($this->admin)->getJson('/api/v1/reporting/notification-rules')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Stock bas')
            ->assertJsonPath('data.0.threshold', '5.000');
        $this->withToken($this->admin)->patchJson("/api/v1/reporting/notification-rules/{$id}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
        $this->withToken($this->admin)->deleteJson("/api/v1/reporting/notification-rules/{$id}")->assertNoContent();

        $this->assertSame(0, DB::table('reporting_notification_rules')->count());
        $this->assertDatabaseHas('base_audit_log', ['action' => 'reporting.rule.created', 'organization_id' => $this->acme]);
    }

    public function test_the_recipient_must_belong_to_the_same_organization(): void
    {
        $stranger = $this->userIn($this->createOrganization('Globex'), []);

        $this->withToken($this->admin)->postJson('/api/v1/reporting/notification-rules', [
            'name' => 'Stock bas', 'type' => 'stock_below_threshold', 'recipient_user_id' => $stranger->id,
        ])->assertUnprocessable();
        $this->withToken($this->admin)->postJson('/api/v1/reporting/notification-rules', [
            'name' => 'Inconnu', 'type' => 'autre', 'recipient_user_id' => $this->recipient->id,
        ])->assertUnprocessable();
    }

    public function test_a_low_stock_event_alerts_only_the_rules_whose_threshold_is_crossed(): void
    {
        $crossed = $this->createRule(['name' => 'Seuil 5', 'type' => 'stock_below_threshold', 'threshold' => 5]);
        $this->createRule(['name' => 'Seuil 2', 'type' => 'stock_below_threshold', 'threshold' => 2]);

        $this->deliver($this->acme, new SimulatedStockLevelLow(['product_name' => 'Article fictif 1', 'available_quantity' => '3']));

        $this->notifications->assertSent(
            ReportingAlert::class,
            fn (object $recipient, Notification $alert): bool => $recipient instanceof User
                && $recipient->getKey() === $this->recipient->getKey()
                && $alert instanceof ReportingAlert
                && $alert->ruleName === 'Seuil 5',
        );
        $this->assertCount(1, $this->notifications->sent());
        $this->assertDatabaseHas('reporting_notification_rules', ['id' => $crossed, 'trigger_count' => 1]);
    }

    public function test_an_overdue_invoice_alerts_the_active_rules_only(): void
    {
        $this->createRule(['name' => 'Retards', 'type' => 'invoice_overdue']);
        $this->createRule(['name' => 'Retards (inactive)', 'type' => 'invoice_overdue', 'is_active' => false]);

        $this->deliver($this->acme, new SimulatedInvoiceOverdue([
            'invoice_id' => 'invoice-1', 'invoice_number' => 'FAC-0001', 'customer_name' => 'Client fictif A',
            'amount_due' => '56000', 'currency' => 'XAF', 'due_on' => '2026-11-20',
        ]));

        $this->assertCount(1, $this->notifications->sent());
        $alert = $this->notifications->sent()[0]['notification'];
        $this->assertInstanceOf(ReportingAlert::class, $alert);
        $this->assertStringContainsString('FAC-0001', $alert->subject);
    }

    public function test_rules_of_another_organization_are_not_triggered(): void
    {
        $this->createRule(['name' => 'Stock bas', 'type' => 'stock_below_threshold']);

        $this->deliver($this->createOrganization('Globex'), new SimulatedStockLevelLow(['product_name' => 'Article fictif 1', 'available_quantity' => '0']));

        $this->assertSame([], $this->notifications->sent());
    }

    public function test_managing_rules_needs_the_permission(): void
    {
        $reader = $this->tokenFor($this->acme, ['reporting.dashboard.read']);

        $this->withToken($reader)->getJson('/api/v1/reporting/notification-rules')->assertForbidden();
    }

    /** @param array<string, mixed> $data */
    private function createRule(array $data): string
    {
        return (string) $this->withToken($this->admin)
            ->postJson('/api/v1/reporting/notification-rules', [...$data, 'recipient_user_id' => $this->recipient->id])
            ->assertCreated()
            ->json('data.id');
    }
}
