<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Organizations\CrossOrganizationWrite;
use Afree\Base\Contracts\Organizations\MissingOrganizationContext;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Organizations\OrganizationScope;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Fixtures\ScopedNote;
use Tests\TestCase;

final class OrganizationIsolationTest extends TestCase
{
    use RefreshDatabase;

    private OrganizationContext $organizations;

    private string $acme;

    private string $globex;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('test_scoped_notes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('body');
            $table->timestampsTz();
        });

        $this->organizations = $this->app->make(OrganizationContext::class);
        $this->acme = (string) Str::uuid();
        $this->globex = (string) Str::uuid();

        $this->organizations->runAs($this->acme, static function (): void {
            ScopedNote::query()->create(['body' => 'acme-1']);
            ScopedNote::query()->create(['body' => 'acme-2']);
        });
        $this->organizations->runAs($this->globex, static function (): void {
            ScopedNote::query()->create(['body' => 'globex-1']);
        });
    }

    public function test_queries_only_see_the_current_organization(): void
    {
        $this->organizations->set($this->acme);

        $this->assertSame(['acme-1', 'acme-2'], ScopedNote::query()->orderBy('body')->pluck('body')->all());
        $this->assertSame(2, ScopedNote::query()->count());
    }

    public function test_records_of_another_organization_cannot_be_found_by_id(): void
    {
        $globexNote = ScopedNote::query()->withoutGlobalScope(OrganizationScope::class)
            ->where('body', 'globex-1')
            ->firstOrFail();

        $this->organizations->set($this->acme);

        $this->assertNull(ScopedNote::query()->find($globexNote->id));
    }

    public function test_creation_takes_the_organization_from_the_context(): void
    {
        $this->organizations->set($this->acme);

        $note = ScopedNote::query()->create(['body' => 'acme-3']);

        $this->assertSame($this->acme, $note->organization_id);
    }

    public function test_creating_a_record_for_another_organization_is_refused(): void
    {
        $this->organizations->set($this->acme);

        $this->expectException(CrossOrganizationWrite::class);
        ScopedNote::query()->create(['organization_id' => $this->globex, 'body' => 'smuggled']);
    }

    public function test_an_existing_record_cannot_change_organization(): void
    {
        $this->organizations->set($this->acme);
        $note = ScopedNote::query()->where('body', 'acme-1')->firstOrFail();
        $note->organization_id = $this->globex;

        $this->expectException(CrossOrganizationWrite::class);
        $note->save();
    }

    public function test_bulk_updates_and_deletes_stay_inside_the_organization(): void
    {
        $this->organizations->set($this->acme);

        $this->assertSame(2, ScopedNote::query()->update(['body' => 'archived']));
        $this->assertSame(2, ScopedNote::query()->delete());

        $this->organizations->set($this->globex);
        $this->assertSame(['globex-1'], ScopedNote::query()->pluck('body')->all());
    }

    public function test_queries_fail_closed_without_an_organization(): void
    {
        $this->organizations->set(null);

        $this->expectException(MissingOrganizationContext::class);
        ScopedNote::query()->count();
    }

    public function test_creation_fails_closed_without_an_organization(): void
    {
        $this->organizations->set(null);

        $this->expectException(MissingOrganizationContext::class);
        ScopedNote::query()->create(['organization_id' => $this->acme, 'body' => 'orphan']);
    }

    public function test_crossing_organizations_requires_an_explicit_opt_out(): void
    {
        $this->organizations->set(null);

        $this->assertSame(3, ScopedNote::query()->withoutGlobalScope(OrganizationScope::class)->count());
    }
}
