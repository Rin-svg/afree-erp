<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Partners\PartnersServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * CSV import of partners (afree_partners, part of issue #13). Every refused
 * line is reported with its line number and the reason: nothing fails
 * silently.
 */
final class PartnerImportApiTest extends TestCase
{
    use RefreshDatabase;

    private string $acme;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_partners'])->assertSuccessful();
        $this->app->register(PartnersServiceProvider::class);
        $this->acme = $this->createOrganization('Acme');
        $this->token = $this->tokenFor('import@acme.test', ['partners.partner.import']);
    }

    public function test_a_valid_csv_creates_the_partners(): void
    {
        $csv = <<<'CSV'
        name,is_customer,is_supplier,email
        Alpha SARL,vrai,faux,contact@alpha.example
        Beta SA,faux,oui,
        CSV;

        $this->upload($csv)
            ->assertOk()
            ->assertJsonPath('data.imported', 2)
            ->assertJsonPath('data.rejected', 0)
            ->assertJsonPath('data.errors', []);

        $this->assertSame(2, DB::table('afreepartners_partner')->count());
        $this->assertDatabaseHas('afreepartners_partner', ['name' => 'Alpha SARL', 'is_customer' => true, 'is_supplier' => false, 'email' => 'contact@alpha.example']);
        $this->assertDatabaseHas('afreepartners_partner', ['name' => 'Beta SA', 'is_customer' => false, 'is_supplier' => true, 'status' => 'active']);
        $this->assertSame(2, DB::table('base_outbox')->where('event_name', 'partners.partner_created')->count());
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'partners.partner.imported')->count());
    }

    public function test_refused_lines_are_reported_with_their_line_number(): void
    {
        $csv = <<<'CSV'
        name,is_customer,is_supplier,email
        ,vrai,faux,
        Sans Email,vrai,faux,pas-un-email
        Sans Rôle,faux,faux,
        Valide SARL,vrai,faux,
        CSV;

        $response = $this->upload($csv)->assertOk()
            ->assertJsonPath('data.imported', 1)
            ->assertJsonPath('data.rejected', 3);

        $this->assertSame(1, DB::table('afreepartners_partner')->count());
        $this->assertDatabaseHas('afreepartners_partner', ['name' => 'Valide SARL']);

        $errors = $response->json('data.errors');
        $this->assertSame([2, 3, 4], array_column($errors, 'line'));
        $this->assertStringContainsString('nom est obligatoire', $errors[0]['message']);
        $this->assertStringContainsString('e-mail invalide', $errors[1]['message']);
        $this->assertStringContainsString('client et/ou fournisseur', $errors[2]['message']);
    }

    public function test_duplicates_are_refused_both_against_the_database_and_the_file(): void
    {
        DB::table('afreepartners_partner')->insert([
            'id' => (string) Str::uuid(), 'organization_id' => $this->acme, 'name' => 'ACME SA',
            'is_customer' => true, 'is_supplier' => false, 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $csv = <<<'CSV'
        name,is_customer,is_supplier
        acme sa,vrai,faux
        Duplicata SARL,vrai,faux
        duplicata sarl,vrai,faux
        CSV;

        $response = $this->upload($csv)->assertOk()
            ->assertJsonPath('data.imported', 1)
            ->assertJsonPath('data.rejected', 2);

        $errors = $response->json('data.errors');
        $this->assertStringContainsString('doublon', $errors[0]['message']);
        $this->assertStringContainsString('doublon', $errors[1]['message']);
        $this->assertSame(2, DB::table('afreepartners_partner')->count());
    }

    public function test_a_file_without_the_name_column_is_refused(): void
    {
        $csv = "societe,is_customer\nAlpha SARL,vrai\n";

        $this->upload($csv)
            ->assertUnprocessable()
            ->assertJsonPath('errors.partner.0', 'En-tête CSV invalide : la colonne « name » est obligatoire.');

        $this->assertSame(0, DB::table('afreepartners_partner')->count());
    }

    public function test_a_file_above_the_row_limit_is_refused(): void
    {
        $lines = ['name'];
        for ($i = 1; $i <= 1001; $i++) {
            $lines[] = "Partenaire {$i},vrai,faux";
        }

        $this->upload(implode("\n", $lines))->assertUnprocessable();

        $this->assertSame(0, DB::table('afreepartners_partner')->count());
    }

    public function test_a_missing_file_is_refused(): void
    {
        $this->withToken($this->token)->post('/api/v1/partners/import')->assertUnprocessable();
    }

    public function test_the_import_requires_its_own_permission(): void
    {
        $csv = "name,is_customer,is_supplier\nAlpha SARL,vrai,faux\n";

        $this->post('/api/v1/partners/import', [
            'file' => UploadedFile::fake()->createWithContent('partenaires.csv', $csv),
        ])->assertUnauthorized();

        $creator = $this->tokenFor('creator@acme.test', ['partners.partner.create']);
        $this->withToken($creator)->post('/api/v1/partners/import', [
            'file' => UploadedFile::fake()->createWithContent('partenaires.csv', $csv),
        ])->assertForbidden();

        $this->assertSame(0, DB::table('afreepartners_partner')->count());
    }

    /** @return TestResponse<JsonResponse> */
    private function upload(string $csv): TestResponse
    {
        $file = UploadedFile::fake()->createWithContent('partenaires.csv', $csv);

        return $this->withToken($this->token)->post('/api/v1/partners/import', ['file' => $file]);
    }

    private function createOrganization(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    /** @param list<string> $permissions */
    private function tokenFor(string $email, array $permissions): string
    {
        $user = User::query()->create([
            'organization_id' => $this->acme,
            'name' => $email,
            'email' => $email,
            'password' => 'a-long-passphrase',
        ]);
        $roles = $this->app->make(RoleManager::class);
        $roles->assign($user, $roles->createRole($this->acme, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
        $this->forgetAuthentication();

        return $user->createToken('test', $permissions)->plainTextToken;
    }

    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }
}
