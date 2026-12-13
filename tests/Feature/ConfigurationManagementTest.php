<?php

namespace Tests\Feature;

use App\Enums\MembershipCategory;
use App\Filament\Resources\MembershipTypes\MembershipTypeResource;
use App\Filament\Resources\MembershipTypes\Pages\ManageMembershipTypes;
use App\Models\MembershipType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ConfigurationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole('Admin'));
    }

    public function test_admin_reaches_configuration_through_navigation_and_the_existing_url(): void
    {
        $this->get('/admin')->assertOk()
            ->assertSee('Konfiguration')
            ->assertSee('Mitgliedsarten &amp; Beiträge', false)
            ->assertSee(MembershipTypeResource::getUrl('index'), false);

        $this->get('/admin/membership-types')->assertOk()
            ->assertSee('Bestehende Kategorien, Jahresbeiträge, Umsatzsteuer und Aktivierung pflegen.');
    }

    #[TestWith(['Admin', true])]
    #[TestWith(['Verwaltung', false])]
    #[TestWith(['Nutzer', false])]
    #[TestWith(['Gast', false])]
    public function test_configuration_permissions_and_direct_access_follow_existing_admin_rights(string $role, bool $allowed): void
    {
        $type = MembershipType::factory()->create();
        $user = User::factory()->create()->assignRole($role);
        $this->actingAs($user);

        $this->assertSame($allowed, $user->can('viewAny', MembershipType::class));
        $this->assertSame($allowed, $user->can('view', $type));
        $this->assertSame($allowed, $user->can('create', MembershipType::class));
        $this->assertSame($allowed, $user->can('update', $type));
        $this->assertSame($allowed, MembershipTypeResource::canAccess());

        if ($allowed) {
            $this->get('/admin/membership-types')->assertOk();
        } else {
            $this->get('/admin/membership-types')->assertForbidden();
            Livewire::test(ManageMembershipTypes::class)->assertForbidden();
        }
    }

    public function test_management_navigation_has_no_configuration_section(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('Verwaltung'));

        $this->get('/admin')->assertOk()
            ->assertDontSee('Konfiguration')
            ->assertDontSee('Mitgliedsarten &amp; Beiträge', false);
    }

    public function test_admin_can_create_existing_configuration_fields_without_changing_other_records(): void
    {
        $existing = MembershipType::factory()->create();
        $before = $existing->fresh()->getAttributes();

        Livewire::test(ManageMembershipTypes::class)
            ->callAction(TestAction::make('create'), [
                'name' => 'Synthetischer Förderbeitrag',
                'category' => MembershipCategory::Supporting->value,
                'annual_fee_cents' => '37.45',
                'vat_rate' => '7',
                'is_active' => false,
            ])
            ->assertHasNoFormErrors();

        $created = MembershipType::where('name', 'Synthetischer Förderbeitrag')->sole();
        $this->assertSame(3745, $created->annual_fee_cents);
        $this->assertSame(MembershipCategory::Supporting, $created->category);
        $this->assertSame('7.00', $created->vat_rate);
        $this->assertFalse($created->is_active);
        $this->assertSame($before, $existing->fresh()->getAttributes());
        $this->assertDatabaseCount('membership_types', 2);
    }

    public function test_admin_can_edit_and_reload_existing_categories_contributions_tax_and_activation(): void
    {
        $type = MembershipType::factory()->create(['annual_fee_cents' => 1234, 'vat_rate' => 0, 'is_active' => false]);
        $id = $type->id;

        Livewire::test(ManageMembershipTypes::class)
            ->mountAction(TestAction::make('edit')->table($type))
            ->assertSchemaStateSet(['annual_fee_cents' => 12.34])
            ->setActionData([
                'name' => 'Synthetischer Passivbeitrag',
                'category' => MembershipCategory::PassiveAdult->value,
                'annual_fee_cents' => '52.67',
                'vat_rate' => '19',
                'is_active' => true,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $updated = $type->fresh();
        $this->assertSame($id, $updated->id);
        $this->assertSame('Synthetischer Passivbeitrag', $updated->name);
        $this->assertSame(MembershipCategory::PassiveAdult, $updated->category);
        $this->assertSame(5267, $updated->annual_fee_cents);
        $this->assertSame('19.00', $updated->vat_rate);
        $this->assertTrue($updated->is_active);
        $this->assertDatabaseCount('membership_types', 1);

        Livewire::test(ManageMembershipTypes::class)
            ->mountAction(TestAction::make('edit')->table($updated))
            ->assertSchemaStateSet(['annual_fee_cents' => 52.67, 'vat_rate' => '19.00', 'is_active' => true]);
    }

    #[TestWith(['name', null])]
    #[TestWith(['category', 'unconfirmed_rule'])]
    #[TestWith(['annual_fee_cents', '-0.01'])]
    #[TestWith(['annual_fee_cents', 'not-a-number'])]
    #[TestWith(['vat_rate', '5'])]
    public function test_invalid_configuration_does_not_change_existing_values(string $field, ?string $value): void
    {
        $type = MembershipType::factory()->create();
        $before = $type->fresh()->getAttributes();

        Livewire::test(ManageMembershipTypes::class)
            ->callAction(TestAction::make('edit')->table($type), [$field => $value])
            ->assertHasFormErrors([$field]);

        $this->assertSame($before, $type->fresh()->getAttributes());
    }

    public function test_create_requires_an_explicit_contribution_without_a_new_price_default(): void
    {
        Livewire::test(ManageMembershipTypes::class)
            ->callAction(TestAction::make('create'), [
                'name' => 'Synthetischer Beitrag',
                'category' => MembershipCategory::Honorary->value,
                'vat_rate' => '0',
                'is_active' => true,
            ])
            ->assertHasFormErrors(['annual_fee_cents']);

        $this->assertDatabaseCount('membership_types', 0);
    }

    public function test_losing_configuration_permission_hides_mutation_actions_on_an_existing_page(): void
    {
        $type = MembershipType::factory()->create();
        $page = Livewire::test(ManageMembershipTypes::class);
        $this->actingAs(User::factory()->create()->assignRole('Verwaltung'));

        $page->assertActionHidden(TestAction::make('create'))
            ->assertActionHidden(TestAction::make('edit')->table($type));
    }
}
