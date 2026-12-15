<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Partners\Infrastructure\Address;
use Afree\Partners\Infrastructure\Contact;
use Afree\Partners\Infrastructure\Partner;
use Afree\Partners\PartnersServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Partner web screens (afree_partners): list, forms, contacts, addresses and
 * CSV import.
 */
final class PartnerWebInterfaceTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL = [
        'partners.partner.read', 'partners.partner.create', 'partners.partner.update',
        'partners.partner.archive', 'partners.partner.import',
        'partners.contact.read', 'partners.contact.manage',
        'partners.address.read', 'partners.address.manage',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_partners'])->assertSuccessful();
        $this->app->register(PartnersServiceProvider::class);
    }

    public function test_partner_screens_require_permissions_and_the_menu_links_to_the_module(): void
    {
        $organization = $this->createOrganization();
        $withoutPermissions = $this->userIn($organization, []);
        $reader = $this->userIn($organization, ['partners.partner.read']);

        $this->actingAs($withoutPermissions)->get(route('partners.index'))->assertForbidden();
        $this->actingAs($withoutPermissions)->get(route('partners.create'))->assertForbidden();
        $this->actingAs($withoutPermissions)->get(route('partners.import'))->assertForbidden();
        $this->actingAs($withoutPermissions)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('/partners', false);

        $this->actingAs($reader)->get(route('partners.index'))
            ->assertOk()
            ->assertSee(__('partners::ui.index.heading'))
            ->assertSee(__('partners::ui.index.empty'));
        $this->actingAs($reader)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('/partners', false);
        $this->actingAs($reader)->get(route('partners.create'))->assertForbidden();
        $this->actingAs($reader)->get(route('partners.import'))->assertForbidden();
    }

    public function test_a_partner_can_be_created_updated_filtered_and_archived_from_the_web_interface(): void
    {
        $this->actingAs($this->userWith(self::ALL));

        $this->post(route('partners.store'), [
            'name' => 'Société Ndiaye SARL',
            'is_customer' => '1',
            'is_supplier' => '0',
            'email' => 'contact@ndiaye.example',
        ])->assertSessionHas('status', __('partners::ui.messages.created'));

        $partner = Partner::query()->where('name', 'Société Ndiaye SARL')->firstOrFail();

        $this->assertDatabaseHas('afreepartners_partner', [
            'id' => $partner->id,
            'is_customer' => true,
            'is_supplier' => false,
            'status' => 'active',
        ]);

        $this->get(route('partners.show', ['partner' => $partner->id]))
            ->assertOk()
            ->assertSee('Société Ndiaye SARL')
            ->assertSee('contact@ndiaye.example');

        $this->get(route('partners.index', ['q' => 'ndiaye']))
            ->assertOk()
            ->assertSee('Société Ndiaye SARL');

        $this->get(route('partners.edit', ['partner' => $partner->id]))
            ->assertOk()
            ->assertSee('Société Ndiaye SARL');

        $this->patch(route('partners.update', ['partner' => $partner->id]), [
            'name' => 'Société Ndiaye SARL',
            'is_customer' => '1',
            'is_supplier' => '1',
            'email' => 'contact@ndiaye.example',
            'phone' => '+237 600 00 00 00',
        ])->assertRedirect(route('partners.show', ['partner' => $partner->id]));

        $this->assertDatabaseHas('afreepartners_partner', [
            'id' => $partner->id,
            'is_supplier' => true,
            'phone' => '+237 600 00 00 00',
        ]);

        $this->post(route('partners.archive', ['partner' => $partner->id]))
            ->assertRedirect(route('partners.show', ['partner' => $partner->id]));

        $this->assertDatabaseHas('afreepartners_partner', ['id' => $partner->id, 'status' => 'archived']);

        $this->get(route('partners.show', ['partner' => $partner->id]))
            ->assertOk()
            ->assertSee(__('partners::ui.show.archived_notice'));

        $this->get(route('partners.edit', ['partner' => $partner->id]))
            ->assertRedirect(route('partners.show', ['partner' => $partner->id]))
            ->assertSessionHasErrors('partner');
    }

    public function test_business_rules_and_validation_errors_are_reported_on_web_forms(): void
    {
        $this->actingAs($this->userWith(self::ALL));

        $this->from(route('partners.create'))->post(route('partners.store'), [
            'name' => 'Sans rôle',
            'is_customer' => '0',
            'is_supplier' => '0',
        ])->assertRedirect(route('partners.create'))
            ->assertSessionHasErrors('partner');

        $this->from(route('partners.create'))->post(route('partners.store'), [
            'name' => '',
            'is_customer' => '1',
        ])->assertRedirect(route('partners.create'))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('afreepartners_partner', 0);

        $this->post(route('partners.store'), [
            'name' => 'Société Test',
            'is_customer' => '1',
            'is_supplier' => '0',
        ]);
        $partner = Partner::query()->where('name', 'Société Test')->firstOrFail();

        $this->from(route('partners.show', ['partner' => $partner->id]))->post(
            route('partners.contacts.store', ['partner' => $partner->id]),
            ['first_name' => '', 'last_name' => 'Diop'],
        )->assertRedirect(route('partners.show', ['partner' => $partner->id]))
            ->assertSessionHasErrors('first_name');
        $this->assertDatabaseCount('afreepartners_contact', 0);

        $this->from(route('partners.show', ['partner' => $partner->id]))->post(
            route('partners.addresses.store', ['partner' => $partner->id]),
            ['type' => 'billing', 'line1' => 'Rue', 'city' => 'Dakar', 'country' => 'Sénégal'],
        )->assertRedirect(route('partners.show', ['partner' => $partner->id]))
            ->assertSessionHasErrors('country');
        $this->assertDatabaseCount('afreepartners_address', 0);

        $this->post(route('partners.archive', ['partner' => $partner->id]));
        $this->from(route('partners.show', ['partner' => $partner->id]))->post(
            route('partners.contacts.store', ['partner' => $partner->id]),
            ['first_name' => 'Awa', 'last_name' => 'Diop'],
        )->assertRedirect(route('partners.show', ['partner' => $partner->id]))
            ->assertSessionHasErrors('partner');
        $this->assertDatabaseCount('afreepartners_contact', 0);
    }

    public function test_contacts_and_addresses_can_be_managed_from_the_partner_page(): void
    {
        $this->actingAs($this->userWith(self::ALL));

        $this->post(route('partners.store'), [
            'name' => 'Société Contacts',
            'is_customer' => '1',
            'is_supplier' => '0',
        ]);
        $partner = Partner::query()->where('name', 'Société Contacts')->firstOrFail();

        $this->post(route('partners.contacts.store', ['partner' => $partner->id]), [
            'first_name' => 'Awa',
            'last_name' => 'Diop',
            'job_title' => 'Acheteuse',
            'email' => 'awa@example.test',
            'phone' => '+221 77 000 00 00',
            'is_primary' => '1',
        ])->assertRedirect(route('partners.show', ['partner' => $partner->id]))
            ->assertSessionHas('status', __('partners::ui.messages.contact_added'));

        $contact = Contact::query()->where('partner_id', $partner->id)->firstOrFail();
        $this->assertDatabaseHas('afreepartners_contact', [
            'id' => $contact->id,
            'first_name' => 'Awa',
            'is_primary' => true,
        ]);

        $this->get(route('partners.show', ['partner' => $partner->id]))
            ->assertOk()
            ->assertSee('Awa Diop')
            ->assertSee(__('partners::ui.contacts.badge_primary'));

        $this->get(route('partners.contacts.edit', ['partner' => $partner->id, 'contact' => $contact->id]))
            ->assertOk()
            ->assertSee('Awa');

        $this->patch(route('partners.contacts.update', ['partner' => $partner->id, 'contact' => $contact->id]), [
            'first_name' => 'Awa',
            'last_name' => 'Ndiaye',
            'job_title' => 'Directrice',
            'is_primary' => '1',
        ])->assertRedirect(route('partners.show', ['partner' => $partner->id]));

        $this->assertDatabaseHas('afreepartners_contact', [
            'id' => $contact->id,
            'last_name' => 'Ndiaye',
            'job_title' => 'Directrice',
        ]);

        $this->post(route('partners.addresses.store', ['partner' => $partner->id]), [
            'type' => 'billing',
            'line1' => '10 rue des Fleurs',
            'city' => 'Dakar',
            'postal_code' => '10000',
            'country' => 'sn',
            'is_default' => '1',
        ])->assertRedirect(route('partners.show', ['partner' => $partner->id]))
            ->assertSessionHas('status', __('partners::ui.messages.address_added'));

        $address = Address::query()->where('partner_id', $partner->id)->firstOrFail();
        $this->assertDatabaseHas('afreepartners_address', [
            'id' => $address->id,
            'type' => 'billing',
            'country' => 'SN',
            'is_default' => true,
        ]);

        $this->get(route('partners.show', ['partner' => $partner->id]))
            ->assertOk()
            ->assertSee('10 rue des Fleurs')
            ->assertSee(__('partners::ui.addresses.badge_default'));

        $this->get(route('partners.addresses.edit', ['partner' => $partner->id, 'address' => $address->id]))
            ->assertOk()
            ->assertSee('10 rue des Fleurs');

        $this->patch(route('partners.addresses.update', ['partner' => $partner->id, 'address' => $address->id]), [
            'type' => 'delivery',
            'line1' => '22 avenue de la Paix',
            'line2' => 'Bâtiment B',
            'city' => 'Dakar',
            'postal_code' => '10000',
            'country' => 'SN',
            'is_default' => '1',
        ])->assertRedirect(route('partners.show', ['partner' => $partner->id]));

        $this->assertDatabaseHas('afreepartners_address', [
            'id' => $address->id,
            'type' => 'delivery',
            'line1' => '22 avenue de la Paix',
            'is_default' => true,
        ]);

        $this->delete(route('partners.contacts.destroy', ['partner' => $partner->id, 'contact' => $contact->id]))
            ->assertRedirect(route('partners.show', ['partner' => $partner->id]));
        $this->assertDatabaseMissing('afreepartners_contact', ['id' => $contact->id]);

        $this->delete(route('partners.addresses.destroy', ['partner' => $partner->id, 'address' => $address->id]))
            ->assertRedirect(route('partners.show', ['partner' => $partner->id]));
        $this->assertDatabaseMissing('afreepartners_address', ['id' => $address->id]);
    }

    public function test_csv_import_reports_imported_and_rejected_lines_on_the_web_screen(): void
    {
        $this->actingAs($this->userWith(self::ALL));

        $csv = "name,is_customer,is_supplier,email\n"
            ."Société Alpha,oui,non,alpha@example.test\n"
            .",oui,non,\n"
            ."Société Alpha,oui,non,\n";

        $response = $this->post(route('partners.import.store'), [
            'file' => UploadedFile::fake()->createWithContent('partners.csv', $csv),
        ]);

        $response->assertRedirect(route('partners.import'))
            ->assertSessionHas('import_report');

        $report = session('import_report');
        $this->assertIsArray($report);
        $this->assertSame(1, $report['imported']);
        $this->assertSame(2, $report['rejected']);
        $this->assertCount(2, $report['errors']);
        $this->assertDatabaseHas('afreepartners_partner', ['name' => 'Société Alpha']);

        $this->get(route('partners.import'))
            ->assertOk()
            ->assertSee(__('partners::ui.import.report_title'))
            ->assertSee(__('partners::ui.import.line', ['line' => 3]))
            ->assertSee(__('partners::ui.import.line', ['line' => 4]));

        $this->from(route('partners.import'))->post(route('partners.import.store'), [])
            ->assertRedirect(route('partners.import'))
            ->assertSessionHasErrors('file');
    }

    public function test_partners_of_another_organization_are_invisible_and_immutable(): void
    {
        $this->actingAs($this->userWith(self::ALL));

        $this->post(route('partners.store'), [
            'name' => 'Acme Partner',
            'is_customer' => '1',
            'is_supplier' => '0',
        ]);
        $partner = Partner::query()->where('name', 'Acme Partner')->firstOrFail();

        $this->actingAs($this->userWith(self::ALL));

        $this->get(route('partners.show', ['partner' => $partner->id]))->assertNotFound();
        $this->get(route('partners.edit', ['partner' => $partner->id]))->assertNotFound();
        $this->patch(route('partners.update', ['partner' => $partner->id]), [
            'name' => 'Hacked',
            'is_customer' => '1',
            'is_supplier' => '0',
        ])->assertNotFound();
        $this->post(route('partners.archive', ['partner' => $partner->id]))->assertNotFound();
        $this->post(route('partners.contacts.store', ['partner' => $partner->id]), [
            'first_name' => 'X',
            'last_name' => 'Y',
        ])->assertNotFound();
        $this->post(route('partners.addresses.store', ['partner' => $partner->id]), [
            'type' => 'billing',
            'line1' => 'Rue',
            'city' => 'Ville',
            'country' => 'FR',
        ])->assertNotFound();

        $this->assertDatabaseHas('afreepartners_partner', [
            'id' => $partner->id,
            'name' => 'Acme Partner',
            'status' => 'active',
        ]);
        $this->assertDatabaseCount('afreepartners_contact', 0);
        $this->assertDatabaseCount('afreepartners_address', 0);

        $this->get(route('partners.index'))
            ->assertOk()
            ->assertDontSee('Acme Partner');
    }

    private function createOrganization(): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $id,
            'name' => 'Organisation '.$id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userWith(array $permissions): User
    {
        return $this->userIn($this->createOrganization(), $permissions);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userIn(string $organizationId, array $permissions): User
    {
        $user = User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Test User',
            'email' => 'user.'.Str::lower(Str::random(10)).'@example.test',
            'password' => 'a-long-passphrase',
        ]);

        if ($permissions !== []) {
            $roles = $this->app->make(RoleManager::class);
            $roles->assign($user, $roles->createRole(
                $organizationId,
                'role_'.Str::lower(Str::random(6)),
                'Rôle',
                $permissions,
            ));
        }

        return $user;
    }
}
