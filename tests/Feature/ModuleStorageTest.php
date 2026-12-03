<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Organizations\MissingOrganizationContext;
use Afree\Base\Contracts\Storage\ModuleStorage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class ModuleStorageTest extends TestCase
{
    public function test_files_are_private_and_scoped_by_organization_and_module(): void
    {
        Storage::fake('local');
        $organization = (string) Str::uuid();
        $otherOrganization = (string) Str::uuid();
        $context = $this->app->make(OrganizationContext::class);
        $storage = $this->app->make(ModuleStorage::class);
        $context->set($organization);

        $storage->put('afree_demo', 'documents/invoice.pdf', 'first organization');
        $this->assertTrue($storage->exists('afree_demo', 'documents/invoice.pdf'));
        $this->assertSame('first organization', $storage->get('afree_demo', 'documents/invoice.pdf'));

        $context->runAs($otherOrganization, function () use ($storage): void {
            $this->assertFalse($storage->exists('afree_demo', 'documents/invoice.pdf'));
            $storage->put('afree_demo', 'documents/invoice.pdf', 'other organization');
            $this->assertSame('other organization', $storage->get('afree_demo', 'documents/invoice.pdf'));
        });

        $this->assertSame('first organization', $storage->get('afree_demo', 'documents/invoice.pdf'));
        $this->assertTrue($storage->delete('afree_demo', 'documents/invoice.pdf'));
        $this->assertFalse($storage->exists('afree_demo', 'documents/invoice.pdf'));
    }

    public function test_traversal_paths_are_rejected(): void
    {
        $storage = $this->app->make(ModuleStorage::class);
        $this->app->make(OrganizationContext::class)->set((string) Str::uuid());

        $this->expectException(InvalidArgumentException::class);
        $storage->put('afree_demo', '../outside.txt', 'blocked');
    }

    public function test_storage_requires_an_organization_context(): void
    {
        $storage = $this->app->make(ModuleStorage::class);

        $this->expectException(MissingOrganizationContext::class);
        $storage->exists('afree_demo', 'documents/invoice.pdf');
    }
}
