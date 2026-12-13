<?php

namespace Tests\Feature;

use App\Filament\Resources\Contacts\Pages\EditContact;
use App\Filament\Resources\Contacts\RelationManagers\DependantsRelationManager;
use App\Filament\Resources\Contacts\RelationManagers\HeldContractsRelationManager;
use App\Filament\Resources\Contacts\RelationManagers\MembershipsRelationManager;
use App\Filament\Resources\Contacts\RelationManagers\PartnersRelationManager;
use App\Models\Contact;
use App\Models\Member;
use App\Models\MembershipContract;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class FamilyContactsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole('Verwaltung'));
    }

    public function test_parent_sees_existing_children_in_separate_households_and_can_unlink_them(): void
    {
        $parent = Contact::factory()->create();
        $child = Contact::factory()->minor()->create();
        $child->guardians()->attach($parent, ['relationship' => 'Mutter', 'is_household' => false]);

        Livewire::test(DependantsRelationManager::class, ['ownerRecord' => $parent, 'pageClass' => EditContact::class])
            ->assertCanSeeTableRecords([$child])
            ->assertSee($child->full_name)
            ->callAction(TestAction::make('detach')->table($child))
            ->assertHasNoFormErrors();

        $this->assertFalse($child->guardians()->whereKey($parent->id)->exists());
    }

    public function test_partner_link_is_symmetric_and_independent_of_household_or_contract(): void
    {
        $first = Contact::factory()->create(['street' => null, 'postal_code' => null, 'city' => null, 'email' => null]);
        $second = Contact::factory()->create(['street' => 'Anderer Weg 2', 'city' => 'Teststadt', 'email' => 'synthetic@example.org']);
        $contract = MembershipContract::factory()->family()->create(['holder_id' => $first->id]);

        Livewire::test(PartnersRelationManager::class, ['ownerRecord' => $first, 'pageClass' => EditContact::class])
            ->callAction(TestAction::make('linkPartner')->table(), ['partner_id' => $second->id])
            ->assertHasNoFormErrors()
            ->assertCanSeeTableRecords([$second]);

        $this->assertTrue($second->partners()->whereKey($first->id)->exists());
        $this->assertNull($first->resolvedAddress());
        $this->assertNull($first->resolvedEmail());
        $this->assertSame(0, $second->memberships()->count());
        $this->assertSame(0, $contract->members()->count());

        Livewire::test(PartnersRelationManager::class, ['ownerRecord' => $second, 'pageClass' => EditContact::class])
            ->assertCanSeeTableRecords([$first])
            ->callAction(TestAction::make('unlinkPartner')->table($first))
            ->assertHasNoFormErrors();

        $this->assertDatabaseCount('contact_partner', 0);
    }

    #[TestWith(['self'])]
    #[TestWith(['minor'])]
    #[TestWith(['unknown'])]
    #[TestWith(['missing'])]
    #[TestWith(['deleted'])]
    #[TestWith(['duplicate'])]
    public function test_invalid_partner_links_are_rejected(string $case): void
    {
        $owner = Contact::factory()->create();
        $partner = $case === 'self' ? $owner : Contact::factory()->create();

        if ($case === 'minor') {
            $partner->update(['birth_date' => today()->subYears(10)]);
        } elseif ($case === 'unknown') {
            $partner->update(['birth_date' => null]);
        } elseif ($case === 'deleted') {
            $partner->delete();
        } elseif ($case === 'duplicate') {
            $partner->linkPartner($owner);
        }

        Livewire::test(PartnersRelationManager::class, ['ownerRecord' => $owner, 'pageClass' => EditContact::class])
            ->callAction(TestAction::make('linkPartner')->table(), ['partner_id' => $case === 'missing' ? 999999 : $partner->id])
            ->assertHasFormErrors(['partner_id']);

        $this->assertDatabaseCount('contact_partner', $case === 'duplicate' ? 2 : 0);
    }

    public function test_minor_owner_cannot_link_an_adult_partner(): void
    {
        $owner = Contact::factory()->minor()->create();
        $partner = Contact::factory()->create();

        Livewire::test(PartnersRelationManager::class, ['ownerRecord' => $owner, 'pageClass' => EditContact::class])
            ->callAction(TestAction::make('linkPartner')->table(), ['partner_id' => $partner->id])
            ->assertHasFormErrors(['partner_id']);

        $this->assertDatabaseCount('contact_partner', 0);
    }

    public function test_contract_people_are_visible_for_members_and_non_member_holder_without_creating_relationships(): void
    {
        $holder = Contact::factory()->create();
        $first = Contact::factory()->create();
        $second = Contact::factory()->minor()->create();
        $contract = MembershipContract::factory()->family()->create(['holder_id' => $holder->id]);
        $membership = Member::factory()->for($contract, 'contract')->for($first, 'contact')->create();
        Member::factory()->for($contract, 'contract')->for($second, 'contact')->create();
        $unrelated = MembershipContract::factory()->family()->create();

        Livewire::test(MembershipsRelationManager::class, ['ownerRecord' => $first, 'pageClass' => EditContact::class])
            ->assertCanSeeTableRecords([$membership])
            ->assertSee($contract->contract_number)
            ->assertSee($holder->full_name)
            ->assertSee($second->full_name);

        Livewire::test(HeldContractsRelationManager::class, ['ownerRecord' => $holder, 'pageClass' => EditContact::class])
            ->assertCanSeeTableRecords([$contract])
            ->assertCanNotSeeTableRecords([$unrelated])
            ->assertSee($first->full_name)
            ->assertSee($second->full_name);

        $this->assertDatabaseCount('contact_partner', 0);
        $this->assertDatabaseCount('contact_guardian', 0);
        $this->assertSame(0, $holder->memberships()->count());
    }

    public function test_plain_member_cannot_access_family_management(): void
    {
        $owner = Contact::factory()->create();
        $this->actingAs(User::factory()->create()->assignRole('Nutzer'));

        $this->get("/admin/contacts/{$owner->id}/edit")->assertForbidden();

        Livewire::test(PartnersRelationManager::class, ['ownerRecord' => $owner, 'pageClass' => EditContact::class])
            ->assertForbidden();
    }
}
