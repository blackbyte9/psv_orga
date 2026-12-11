<?php

namespace Tests\Feature;

use App\Filament\Resources\Contacts\Pages\EditContact;
use App\Filament\Resources\Contacts\RelationManagers\GuardiansRelationManager;
use App\Filament\Resources\Contacts\RelationManagers\MembershipsRelationManager;
use App\Models\Contact;
use App\Models\Member;
use App\Models\MembershipContract;
use App\Models\MembershipType;
use App\Models\User;
use Database\Seeders\MembershipTypeSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\AttachAction;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_board_can_manage_members_but_plain_member_cannot(): void
    {
        $board = User::factory()->create()->assignRole('Verwaltung');
        $plain = User::factory()->create()->assignRole('Nutzer');

        $this->assertTrue($board->can('create', Member::class));
        $this->assertTrue($board->can('viewAny', Contact::class));
        $this->assertFalse($plain->can('viewAny', Member::class));
        $this->assertFalse($plain->can('viewAny', MembershipContract::class));
    }

    public function test_member_activity_respects_join_and_leave_dates(): void
    {
        $member = Member::factory()->for(MembershipType::factory())->create([
            'joined_at' => '2024-03-01',
            'left_at' => '2025-06-30',
        ]);

        $this->assertFalse($member->isActiveOn(now()->setDate(2024, 2, 28)));
        $this->assertTrue($member->isActiveOn(now()->setDate(2025, 1, 1)));
        $this->assertFalse($member->isActiveOn(now()->setDate(2025, 7, 1)));
    }

    public function test_family_contract_links_all_members_to_the_holder(): void
    {
        $holder = Contact::factory()->create();
        $contract = MembershipContract::factory()->family()->create(['holder_id' => $holder->id]);

        $child = Contact::factory()->minor()->create();
        $child->guardians()->attach($holder, ['relationship' => 'Mutter']);

        Member::factory()->for($contract, 'contract')->for($holder, 'contact')->create();
        Member::factory()->for($contract, 'contract')->for($child, 'contact')->create();

        $this->assertCount(2, $contract->members);
        $this->assertTrue($child->isMinorOn(now()));
        $this->assertSame($holder->id, $child->memberships->first()->contract->holder_id);
        $this->assertSame([$child->id], $holder->dependants->pluck('id')->all());
    }

    public function test_login_account_is_generated_automatically(): void
    {
        $withEmail = Contact::factory()->create(['email' => 'anna@example.org']);
        $child = Contact::factory()->minor()->create(['email' => null]);

        $this->assertSame('anna@example.org', $withEmail->user->email);
        $this->assertTrue($withEmail->user->hasRole('Nutzer'));
        $this->assertSame("kontakt-{$child->id}@psv-pferde.invalid", $child->user->email);
    }

    public function test_child_inherits_missing_data_from_household_guardian(): void
    {
        $mother = Contact::factory()->create(['street' => 'Mutterweg 1', 'postal_code' => '89073', 'city' => 'Ulm', 'phone' => '111', 'email' => 'm@example.org']);
        $father = Contact::factory()->create(['street' => 'Vaterweg 2', 'postal_code' => '89231', 'city' => 'Neu-Ulm', 'phone' => '222', 'email' => 'v@example.org']);
        $child = Contact::factory()->minor()->create(['street' => null, 'postal_code' => null, 'city' => null, 'email' => null, 'phone' => null]);
        $child->guardians()->attach($mother, ['relationship' => 'Mutter']);
        $child->guardians()->attach($father, ['relationship' => 'Vater', 'is_household' => true]);
        $child->refresh();

        $this->assertSame('Vaterweg 2, 89231 Neu-Ulm', $child->resolvedAddress());
        $this->assertSame('v@example.org', $child->resolvedEmail());
        $this->assertSame(['v@example.org', 'm@example.org'], array_column($child->resolvedEmails(), 'address'));
        $this->assertTrue($child->resolvedEmails()[0]['is_main']);
        $this->assertSame(['222', '111'], array_column($child->resolvedPhones(), 'number'));
    }

    public function test_primary_email_choice_is_respected(): void
    {
        $contact = Contact::factory()->create(['email' => 'a@example.org', 'email_2' => 'b@example.org', 'primary_email' => 2]);

        $this->assertSame('b@example.org', $contact->resolvedEmail());
    }

    public function test_only_admin_can_manage_prices_and_roles(): void
    {
        $admin = User::factory()->create()->assignRole('Admin');
        $staff = User::factory()->create()->assignRole('Verwaltung');

        $this->actingAs($admin)->get('/admin/membership-types')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($staff)->get('/admin/membership-types')->assertForbidden();
        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
    }

    public function test_membership_can_be_added_to_contact_by_choosing_a_contract(): void
    {
        $board = User::factory()->create()->assignRole('Verwaltung');
        $contract = MembershipContract::factory()->create();
        $contact = Contact::factory()->create();
        $type = MembershipType::factory()->create();

        $this->actingAs($board);

        Livewire::test(MembershipsRelationManager::class, ['ownerRecord' => $contact, 'pageClass' => EditContact::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), [
                'membership_contract_id' => $contract->id,
                'membership_type_id' => $type->id,
                'member_number' => 'M-1',
                'joined_at' => '2026-01-01',
            ])
            ->assertHasNoFormErrors();

        $this->assertSame($contract->id, $contact->memberships()->first()->membership_contract_id);
    }

    public function test_contract_has_selectable_membership_type(): void
    {
        $type = MembershipType::factory()->create();
        $contract = MembershipContract::factory()->create(['membership_type_id' => $type->id]);

        $this->assertTrue($contract->membershipType->is($type));
    }

    public function test_guardian_can_be_attached_to_contact(): void
    {
        $board = User::factory()->create()->assignRole('Verwaltung');
        $child = Contact::factory()->minor()->create();
        $parent = Contact::factory()->create(['first_name' => 'Erika', 'last_name' => 'Muster']);

        $this->actingAs($board);

        Livewire::test(GuardiansRelationManager::class, ['ownerRecord' => $child, 'pageClass' => EditContact::class])
            ->callAction(TestAction::make(AttachAction::class)->table(), [
                'recordId' => $parent->id,
                'relationship' => 'Mutter',
                'is_legal_guardian' => true,
            ])
            ->assertHasNoFormErrors();

        $this->assertTrue($child->guardians()->whereKey($parent->id)->exists());
    }

    public function test_member_cannot_exist_without_contract(): void
    {
        $this->expectException(QueryException::class);

        Member::factory()->create(['membership_contract_id' => null]);
    }

    public function test_seeder_creates_all_membership_categories(): void
    {
        $this->seed(MembershipTypeSeeder::class);
        $this->seed(MembershipTypeSeeder::class);

        $this->assertSame(6, MembershipType::count());
    }

    public function test_board_can_open_contact_and_contract_lists(): void
    {
        $board = User::factory()->create()->assignRole('Verwaltung');
        $contract = MembershipContract::factory()->create();

        $this->actingAs($board)->get('/admin/contacts')->assertOk();
        $this->actingAs($board)->get('/admin/membership-contracts')->assertOk();
        $this->actingAs($board)->get("/admin/membership-contracts/{$contract->id}/edit")->assertOk();
        $this->actingAs($board)->get("/admin/contacts/{$contract->holder_id}/edit")->assertOk();
    }
}
