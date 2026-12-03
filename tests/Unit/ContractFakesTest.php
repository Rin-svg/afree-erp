<?php

declare(strict_types=1);

namespace Tests\Unit;

use Afree\Base\Contracts\Notifications\NotificationSender;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Settings\ModuleSettings;
use Afree\Base\Contracts\Storage\ModuleStorage;
use Afree\Base\Contracts\Testing\AuditTrailFake;
use Afree\Base\Contracts\Testing\IdempotencyFake;
use Afree\Base\Contracts\Testing\ModuleSettingsFake;
use Afree\Base\Contracts\Testing\ModuleStorageFake;
use Afree\Base\Contracts\Testing\NotificationSenderFake;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

final class ContractFakesTest extends TestCase
{
    public function test_idempotency_fake_runs_a_message_once_and_retries_after_failure(): void
    {
        $fake = new IdempotencyFake;
        $calls = 0;
        $failed = false;

        try {
            $fake->once('inventory.reserve_stock', 'message-1', static function (): void {
                throw new RuntimeException('temporary failure');
            });
        } catch (RuntimeException) {
            $failed = true;
            $fake->assertNotProcessed('inventory.reserve_stock', 'message-1');
        }

        $this->assertTrue($failed);
        $this->assertTrue($fake->once('inventory.reserve_stock', 'message-1', static function () use (&$calls): void {
            $calls++;
        }));
        $this->assertFalse($fake->once('inventory.reserve_stock', 'message-1', static function () use (&$calls): void {
            $calls++;
        }));
        $this->assertSame(1, $calls);
        $fake->assertProcessed('inventory.reserve_stock', 'message-1');
    }

    public function test_audit_fake_records_the_full_contract_call(): void
    {
        $fake = new AuditTrailFake;
        $fake->record('sales.order.confirmed', 'order', 'order-1', ['after' => ['status' => 'confirmed']], ['source' => 'test']);

        $this->assertSame([[
            'action' => 'sales.order.confirmed',
            'subject_type' => 'order',
            'subject_id' => 'order-1',
            'changes' => ['after' => ['status' => 'confirmed']],
            'metadata' => ['source' => 'test'],
        ]], $fake->records());
    }

    public function test_notification_fake_binds_and_records_deliveries(): void
    {
        $fake = NotificationSenderFake::install($this->app);
        $recipient = new \stdClass;
        $notification = new class extends Notification {};

        $this->app->make(NotificationSender::class)->send($recipient, $notification);

        $fake->assertSent($notification::class, static fn (object $sentRecipient): bool => $sentRecipient === $recipient);
        $this->assertSame($recipient, $fake->sent()[0]['recipient']);
    }

    public function test_settings_fake_isolated_by_module_and_can_be_bound(): void
    {
        $fake = ModuleSettingsFake::install($this->app);
        $settings = $this->app->make(ModuleSettings::class);
        $organizations = $this->app->make(OrganizationContext::class);
        $organizationId = (string) Str::uuid();
        $organizations->set($organizationId);
        $settings->set('afree_sales', 'dashboard.layout', ['density' => 'compact']);

        $this->assertSame(['density' => 'compact'], $fake->get('afree_sales', 'dashboard.layout'));
        $this->assertSame('default', $fake->get('afree_inventory', 'dashboard.layout', 'default'));

        $organizations->set((string) Str::uuid());
        $this->assertSame('default', $settings->get('afree_sales', 'dashboard.layout', 'default'));
    }

    public function test_storage_fake_keeps_organization_and_module_boundaries(): void
    {
        $fake = ModuleStorageFake::install($this->app);
        $storage = $this->app->make(ModuleStorage::class);
        $organizations = $this->app->make(OrganizationContext::class);
        $firstOrganization = (string) Str::uuid();
        $secondOrganization = (string) Str::uuid();

        $organizations->set($firstOrganization);
        $storage->put('afree_sales', 'documents/order.pdf', 'sales file');
        $this->assertSame('sales file', $storage->get('afree_sales', 'documents/order.pdf'));
        $this->assertFalse($storage->exists('afree_inventory', 'documents/order.pdf'));

        $organizations->set($secondOrganization);
        $this->assertFalse($storage->exists('afree_sales', 'documents/order.pdf'));
        $storage->put('afree_sales', 'documents/order.pdf', 'other organization');

        $organizations->set($firstOrganization);
        $this->assertSame('sales file', $fake->get('afree_sales', 'documents/order.pdf'));
        $organizations->set($secondOrganization);
        $this->assertSame('other organization', $storage->get('afree_sales', 'documents/order.pdf'));
    }
}
