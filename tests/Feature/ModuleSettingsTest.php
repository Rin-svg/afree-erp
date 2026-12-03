<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Organizations\MissingOrganizationContext;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Settings\ModuleSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class ModuleSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_are_scoped_by_module_and_organization(): void
    {
        $organization = $this->createOrganization();
        $otherOrganization = $this->createOrganization();
        $context = $this->app->make(OrganizationContext::class);
        $settings = $this->app->make(ModuleSettings::class);
        $context->set($organization);

        $settings->set('afree_demo', 'dashboard.layout', ['density' => 'compact']);
        $this->assertSame(
            ['density' => 'compact'],
            $settings->get('afree_demo', 'dashboard.layout'),
        );
        $this->assertSame('default', $settings->get('afree_sales', 'dashboard.layout', 'default'));

        $context->runAs($otherOrganization, function () use ($settings): void {
            $this->assertSame('default', $settings->get('afree_demo', 'dashboard.layout', 'default'));
            $settings->set('afree_demo', 'dashboard.layout', ['density' => 'comfortable']);
        });

        $this->assertSame(
            ['density' => 'compact'],
            $settings->get('afree_demo', 'dashboard.layout'),
        );

        $context->set(null);

        $this->expectException(MissingOrganizationContext::class);
        $settings->get('afree_demo', 'dashboard.layout');
    }

    public function test_invalid_module_ids_and_setting_keys_are_rejected(): void
    {
        $this->app->make(OrganizationContext::class)->set((string) Str::uuid());
        $settings = $this->app->make(ModuleSettings::class);

        try {
            $settings->get('afree_demo;drop', 'key');
            $this->fail('Invalid module ids must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Invalid module id', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $settings->set('afree_demo', '../secret', 'value');
    }

    private function createOrganization(): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $id,
            'name' => 'Settings '.substr($id, 0, 8),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }
}
