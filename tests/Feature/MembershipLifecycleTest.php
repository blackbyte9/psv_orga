<?php

namespace Tests\Feature;

use App\Filament\Resources\Contacts\Pages\EditContact;
use App\Filament\Resources\Contacts\RelationManagers\MembershipsRelationManager;
use App\Filament\Resources\MembershipContracts\Pages\EditMembershipContract;
use App\Filament\Resources\MembershipContracts\RelationManagers\MembersRelationManager;
use App\Models\Contact;
use App\Models\Member;
use App\Models\MembershipContract;
use App\Models\MembershipType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Uid\Ulid;
use Tests\TestCase;

class MembershipLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 12, 13)->startOfDay());
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole('Verwaltung'));
    }

    protected function tearDown(): void
    {
        Str::createUlidsNormally();

        parent::tearDown();
    }

    #[TestWith([false, false])]
    #[TestWith([false, true])]
    #[TestWith([true, false])]
    #[TestWith([true, true])]
    public function test_both_create_forms_allow_optional_number_without_departure(bool $fromContract, bool $manual): void
    {
        $contact = Contact::factory()->create();
        $contract = MembershipContract::factory()->create();
        $type = MembershipType::factory()->create();

        Livewire::test($fromContract ? MembersRelationManager::class : MembershipsRelationManager::class, [
            'ownerRecord' => $fromContract ? $contract : $contact,
            'pageClass' => $fromContract ? EditMembershipContract::class : EditContact::class,
        ])
            ->mountAction(TestAction::make('create')->table())
            ->assertFormFieldDoesNotExist('left_at')
            ->setActionData([
                'contact_id' => $contact->id,
                'membership_contract_id' => $contract->id,
                'membership_type_id' => $type->id,
                'member_number' => $manual ? 'MANUAL-TEST' : null,
                'joined_at' => '2026-01-01',
                'left_at' => '2026-03-01',
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $member = $contact->memberships()->sole();
        $this->assertNull($member->left_at);
        $this->assertSame($contract->id, $member->membership_contract_id);
        if ($manual) {
            $this->assertSame('MANUAL-TEST', $member->member_number);
        } else {
            $this->assertStringStartsWith('M-', $member->member_number);
            $this->assertTrue(Str::isUlid(substr($member->member_number, 2)));
        }
    }

    public function test_automatic_numbers_retry_database_collision_with_archived_manual_number(): void
    {
        $first = new Ulid('01ARZ3NDEKTSV4RRFFQ69G5FAV');
        $second = new Ulid('01ARZ3NDEKTSV4RRFFQ69G5FAW');
        $archived = Member::factory()->create(['member_number' => 'M-'.$first]);
        $archived->delete();
        Str::createUlidsUsingSequence([$first, $second]);

        $created = Member::factory()->create(['member_number' => null]);

        $this->assertSame('M-'.$second, $created->member_number);
        $this->assertSame('M-'.$first, $archived->fresh()->member_number);
        $this->assertNotSame($archived->id, $created->id);
        $this->assertDatabaseCount('members', 2);
    }

    public function test_exhausted_number_collisions_fail_explicitly_without_creating_membership(): void
    {
        $collision = new Ulid('01ARZ3NDEKTSV4RRFFQ69G5FAV');
        Member::factory()->create(['member_number' => 'M-'.$collision]);
        Str::createUlidsUsingSequence(array_fill(0, 10, $collision));
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Keine eindeutige Mitgliedsnummer verfügbar');

        try {
            Member::factory()->create(['member_number' => null]);
        } finally {
            $this->assertDatabaseCount('members', 1);
        }
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_manual_number_collision_with_archived_record_is_a_form_error(bool $fromContract): void
    {
        $existing = Member::factory()->create(['member_number' => 'MANUAL-TEST']);
        $existing->delete();
        $contact = Contact::factory()->create();
        $contract = MembershipContract::factory()->create();
        $type = MembershipType::factory()->create();

        Livewire::test($fromContract ? MembersRelationManager::class : MembershipsRelationManager::class, [
            'ownerRecord' => $fromContract ? $contract : $contact,
            'pageClass' => $fromContract ? EditMembershipContract::class : EditContact::class,
        ])->callAction(TestAction::make('create')->table(), [
            'contact_id' => $contact->id,
            'membership_contract_id' => $contract->id,
            'membership_type_id' => $type->id,
            'member_number' => 'MANUAL-TEST',
            'joined_at' => '2026-01-01',
        ])->assertHasFormErrors(['member_number']);

        $this->assertDatabaseCount('members', 1);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_editing_preserves_existing_number_when_blank_and_allows_manual_override(bool $fromContract): void
    {
        $member = Member::factory()->create(['member_number' => 'EXISTING-TEST', 'joined_at' => '2025-01-01']);
        $id = $member->id;
        $parameters = [
            'ownerRecord' => $fromContract ? $member->contract : $member->contact,
            'pageClass' => $fromContract ? EditMembershipContract::class : EditContact::class,
        ];
        $manager = $fromContract ? MembersRelationManager::class : MembershipsRelationManager::class;

        Livewire::test($manager, $parameters)
            ->callAction(TestAction::make('edit')->table($member), ['member_number' => null])
            ->assertHasNoFormErrors();

        $this->assertSame('EXISTING-TEST', $member->fresh()->member_number);

        Livewire::test($manager, $parameters)
            ->callAction(TestAction::make('edit')->table($member), ['member_number' => 'CHANGED-TEST'])
            ->assertHasNoFormErrors();

        $this->assertSame('CHANGED-TEST', $member->fresh()->member_number);
        $this->assertSame($id, $member->fresh()->id);
    }

    #[TestWith([false, '2027-02-28'])]
    #[TestWith([true, '2026-03-15'])]
    public function test_departure_suggests_year_end_but_allows_other_dates_correction_and_cancellation(bool $fromContract, string $date): void
    {
        $contract = MembershipContract::factory()->family()->create();
        $member = Member::factory()->for($contract, 'contract')->create(['joined_at' => '2025-01-01']);
        $other = Member::factory()->for($contract, 'contract')->create();
        $parameters = [
            'ownerRecord' => $fromContract ? $contract : $member->contact,
            'pageClass' => $fromContract ? EditMembershipContract::class : EditContact::class,
        ];
        $manager = $fromContract ? MembersRelationManager::class : MembershipsRelationManager::class;

        Livewire::test($manager, $parameters)
            ->mountAction(TestAction::make('recordDeparture')->table($member))
            ->assertSchemaStateSet(['left_at' => '2026-12-31'])
            ->setActionData(['left_at' => $date])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertSame($date, $member->fresh()->left_at->toDateString());
        $this->assertTrue($member->fresh()->isActiveOn(Carbon::parse($date)->endOfDay()));
        $this->assertFalse($member->fresh()->isActiveOn(Carbon::parse($date)->addDay()));
        $this->assertNull($other->fresh()->left_at);
        $this->assertNull($contract->fresh()->ends_at);

        Livewire::test($manager, $parameters)
            ->callAction(TestAction::make('recordDeparture')->table($member), ['left_at' => '2027-06-30'])
            ->assertHasNoFormErrors();
        $this->assertSame('2027-06-30', $member->fresh()->left_at->toDateString());

        Livewire::test($manager, $parameters)
            ->callAction(TestAction::make('cancelDeparture')->table($member))
            ->assertHasNoFormErrors();

        $this->assertNull($member->fresh()->left_at);
        $this->assertModelExists($member);
        $this->assertTrue($member->fresh()->isActiveOn(Carbon::parse('2028-01-01')));
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_departure_before_entry_and_entry_after_departure_are_rejected(bool $fromContract): void
    {
        $member = Member::factory()->create(['joined_at' => '2026-01-01', 'left_at' => '2026-06-30']);
        $parameters = [
            'ownerRecord' => $fromContract ? $member->contract : $member->contact,
            'pageClass' => $fromContract ? EditMembershipContract::class : EditContact::class,
        ];
        $manager = $fromContract ? MembersRelationManager::class : MembershipsRelationManager::class;

        Livewire::test($manager, $parameters)
            ->callAction(TestAction::make('recordDeparture')->table($member), ['left_at' => '2025-12-31'])
            ->assertHasFormErrors(['left_at']);
        Livewire::test($manager, $parameters)
            ->callAction(TestAction::make('edit')->table($member), ['joined_at' => '2026-07-01'])
            ->assertHasFormErrors(['joined_at']);

        $this->assertSame('2026-06-30', $member->fresh()->left_at->toDateString());
        $this->assertSame('2026-01-01', $member->fresh()->joined_at->toDateString());
    }

    #[TestWith(['2025-12-31 23:59:59', false])]
    #[TestWith(['2026-01-01 00:00:00', true])]
    #[TestWith(['2026-12-31 23:59:59', true])]
    #[TestWith(['2027-01-01 00:00:00', false])]
    public function test_activity_uses_calendar_days_including_the_complete_departure_day(string $date, bool $active): void
    {
        $member = Member::factory()->create(['joined_at' => '2026-01-01', 'left_at' => '2026-12-31']);

        $this->assertSame($active, $member->isActiveOn(Carbon::parse($date)));
    }

    public function test_model_rejects_departure_before_entry_without_changing_record(): void
    {
        $member = Member::factory()->create(['joined_at' => '2026-01-01']);
        $this->expectException(ValidationException::class);

        try {
            $member->update(['left_at' => '2025-12-31']);
        } finally {
            $this->assertNull($member->fresh()->left_at);
        }
    }

    public function test_plain_member_cannot_manage_departures(): void
    {
        $member = Member::factory()->create();
        $this->actingAs(User::factory()->create()->assignRole('Nutzer'));

        Livewire::test(MembersRelationManager::class, [
            'ownerRecord' => $member->contract,
            'pageClass' => EditMembershipContract::class,
        ])->assertForbidden();
    }
}
