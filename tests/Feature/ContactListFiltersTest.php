<?php

namespace Tests\Feature;

use App\Filament\Resources\Contacts\Pages\ListContacts;
use App\Models\Contact;
use App\Models\Member;
use App\Models\MembershipContract;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ContactListFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 12, 14)->startOfDay());
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole('Verwaltung'));
    }

    public function test_contract_filter_includes_holder_without_membership_and_ended_memberships(): void
    {
        $holder = Contact::factory()->create();
        $member = Contact::factory()->create();
        $without = Contact::factory()->create();
        $contract = MembershipContract::factory()->create(['holder_id' => $holder->id, 'ends_at' => '2025-12-31']);
        Member::factory()->for($member, 'contact')->for($contract, 'contract')
            ->create(['joined_at' => '2020-01-01', 'left_at' => '2025-12-31']);

        Livewire::test(ListContacts::class)
            ->filterTable('has_contract', true)
            ->assertCanSeeTableRecords([$holder, $member])
            ->assertCanNotSeeTableRecords([$without])
            ->filterTable('has_contract', false)
            ->assertCanSeeTableRecords([$without])
            ->assertCanNotSeeTableRecords([$holder, $member]);
    }

    public function test_role_filter_uses_all_actual_account_roles_and_excludes_missing_accounts(): void
    {
        $multiple = Contact::factory()->create();
        $multiple->user->syncRoles(['Admin', 'Verwaltung']);
        $plain = Contact::factory()->create();
        $without = Contact::factory()->create();
        $without->update(['user_id' => null]);
        $adminId = $multiple->user->roles->firstWhere('name', 'Admin')->id;
        $staffId = $multiple->user->roles->firstWhere('name', 'Verwaltung')->id;
        $plainId = $plain->user->roles->sole()->id;

        Livewire::test(ListContacts::class)
            ->filterTable('user_roles', [$adminId])
            ->assertCanSeeTableRecords([$multiple])
            ->assertCanNotSeeTableRecords([$plain, $without])
            ->filterTable('user_roles', [$staffId, $plainId])
            ->assertCanSeeTableRecords([$multiple, $plain])
            ->assertCanNotSeeTableRecords([$without])
            ->assertTableColumnStateSet('user.roles.name', ['Admin', 'Verwaltung'], $multiple);
    }

    public function test_age_filter_uses_completed_years_and_includes_exact_next_birthday(): void
    {
        $turnsNineteen = Contact::factory()->create(['birth_date' => '2007-12-14']);
        $nineteenTomorrow = Contact::factory()->create(['birth_date' => '2007-12-15']);
        $turnsEighteen = Contact::factory()->create(['birth_date' => '2008-12-14']);
        $unknown = Contact::factory()->create(['birth_date' => null]);

        Livewire::test(ListContacts::class)
            ->filterTable('age', ['operator' => '>', 'years' => 18])
            ->assertCanSeeTableRecords([$turnsNineteen])
            ->assertCanNotSeeTableRecords([$nineteenTomorrow, $turnsEighteen, $unknown])
            ->assertTableColumnStateSet('age', 19, $turnsNineteen)
            ->filterTable('age', ['years' => null])
            ->assertCanSeeTableRecords([$turnsNineteen, $nineteenTomorrow, $turnsEighteen, $unknown])
            ->assertTableColumnStateSet('age', null, $unknown);
    }

    public function test_zero_age_filter_is_applied_and_does_not_treat_missing_date_as_zero(): void
    {
        $one = Contact::factory()->create(['birth_date' => '2025-12-14']);
        $baby = Contact::factory()->create(['birth_date' => '2026-01-01']);
        $unknown = Contact::factory()->create(['birth_date' => null]);

        Livewire::test(ListContacts::class)
            ->filterTable('age', ['years' => 0])
            ->assertCanSeeTableRecords([$one])
            ->assertCanNotSeeTableRecords([$baby, $unknown]);
    }

    public function test_less_than_age_filter_excludes_exact_threshold_birthday_and_unknown_birthdays(): void
    {
        $underEighteen = Contact::factory()->create(['birth_date' => '2008-12-15']);
        $turnsEighteen = Contact::factory()->create(['birth_date' => '2008-12-14']);
        $older = Contact::factory()->create(['birth_date' => '2007-12-14']);
        $unknown = Contact::factory()->create(['birth_date' => null]);
        $future = Contact::factory()->create(['birth_date' => '2027-01-01']);

        Livewire::test(ListContacts::class)
            ->set('tableDeferredFilters.age', ['operator' => '<', 'years' => 18])
            ->call('applyTableFilters')
            ->assertHasNoErrors()
            ->assertCanSeeTableRecords([$underEighteen])
            ->assertCanNotSeeTableRecords([$turnsEighteen, $older, $unknown, $future])
            ->filterTable('age', ['operator' => '<', 'years' => 0])
            ->assertCanNotSeeTableRecords([$underEighteen, $turnsEighteen, $older, $unknown, $future])
            ->removeTableFilter('age')
            ->assertHasNoErrors()
            ->assertCanSeeTableRecords([$underEighteen, $turnsEighteen, $older, $unknown, $future]);
    }

    #[TestWith(['>=', 18, 'operator'])]
    #[TestWith(['', 18, 'operator'])]
    #[TestWith(['<', -1, 'years'])]
    #[TestWith(['>', '18.5', 'years'])]
    #[TestWith(['<', 'invalid', 'years'])]
    #[TestWith(['>', '99999999999999999999', 'years'])]
    public function test_invalid_age_filter_values_are_rejected_before_applying(string $operator, int|string $years, string $field): void
    {
        Livewire::test(ListContacts::class)
            ->set('tableDeferredFilters.age', ['operator' => $operator, 'years' => $years])
            ->call('applyTableFilters')
            ->assertHasErrors(['tableDeferredFilters.age.'.$field]);
    }

    public function test_email_can_be_hidden_and_shown_using_existing_column_selection(): void
    {
        $contact = Contact::factory()->create(['email' => 'synthetic-email-column@example.invalid']);
        $page = Livewire::test(ListContacts::class)
            ->assertCanSeeTableRecords([$contact]);
        $columns = $page->get('tableColumns');

        foreach ($columns as &$column) {
            if ($column['name'] === 'email') {
                $column['isToggled'] = false;
            }
        }
        unset($column);

        $page->call('applyTableColumnManager', $columns);

        $this->assertArrayNotHasKey('email', $page->instance()->getTable()->getVisibleColumns());
        $this->assertArrayHasKey('user.email', $page->instance()->getTable()->getVisibleColumns());

        foreach ($columns as &$column) {
            if ($column['name'] === 'email') {
                $column['isToggled'] = true;
            }
        }
        unset($column);

        $page->call('applyTableColumnManager', $columns)
            ->assertTableColumnStateSet('email', 'synthetic-email-column@example.invalid', $contact);

        $this->assertArrayHasKey('email', $page->instance()->getTable()->getVisibleColumns());
    }

    public function test_leap_day_birthdays_use_the_same_completed_years_for_filter_and_column(): void
    {
        $leapBirthday = Contact::factory()->create(['birth_date' => '2008-02-29']);
        $this->travelTo(now()->setDate(2027, 2, 28)->startOfDay());

        Livewire::test(ListContacts::class)
            ->assertTableColumnStateSet('age', 18, $leapBirthday)
            ->filterTable('age', ['years' => 18])
            ->assertCanNotSeeTableRecords([$leapBirthday])
            ->filterTable('age', ['operator' => '<', 'years' => 19])
            ->assertCanSeeTableRecords([$leapBirthday]);

        $this->travelTo(now()->setDate(2027, 3, 1)->startOfDay());

        Livewire::test(ListContacts::class)
            ->assertTableColumnStateSet('age', 19, $leapBirthday)
            ->filterTable('age', ['years' => 18])
            ->assertCanSeeTableRecords([$leapBirthday])
            ->filterTable('age', ['operator' => '<', 'years' => 19])
            ->assertCanNotSeeTableRecords([$leapBirthday]);
    }

    #[TestWith(['>'])]
    #[TestWith(['<'])]
    public function test_contract_role_and_age_filters_are_grouped_correctly_in_combination(string $operator): void
    {
        $match = Contact::factory()->create(['birth_date' => '1980-01-01']);
        $match->user->syncRoles(['Admin', 'Verwaltung']);
        MembershipContract::factory()->create(['holder_id' => $match->id]);
        $youngHolder = Contact::factory()->create(['birth_date' => '2010-01-01']);
        $youngHolder->user->syncRoles(['Admin']);
        MembershipContract::factory()->create(['holder_id' => $youngHolder->id]);
        $wrongRole = Contact::factory()->create(['birth_date' => $operator === '>' ? '1980-01-01' : '2010-01-01']);
        MembershipContract::factory()->create(['holder_id' => $wrongRole->id]);
        $without = Contact::factory()->create(['birth_date' => $operator === '>' ? '1980-01-01' : '2010-01-01']);
        $without->user->syncRoles(['Admin']);
        $roleId = $match->user->roles->firstWhere('name', 'Admin')->id;

        Livewire::test(ListContacts::class)
            ->filterTable('age', ['operator' => $operator, 'years' => 18])
            ->filterTable('user_roles', [$roleId])
            ->filterTable('has_contract', true)
            ->assertCanSeeTableRecords([$operator === '>' ? $match : $youngHolder])
            ->assertCanNotSeeTableRecords([$operator === '>' ? $youngHolder : $match, $wrongRole, $without])
            ->filterTable('has_contract', false)
            ->assertCanSeeTableRecords([$without])
            ->assertCanNotSeeTableRecords([$match, $youngHolder, $wrongRole]);
    }

    public function test_optional_columns_use_earliest_entry_and_explicit_family_links_across_households(): void
    {
        $parent = Contact::factory()->create();
        $child = Contact::factory()->minor()->create();
        $child->guardians()->attach($parent, ['relationship' => 'Mutter', 'is_household' => false]);
        $contract = MembershipContract::factory()->create(['holder_id' => $parent->id]);
        $previousContract = MembershipContract::factory()->create(['holder_id' => $parent->id]);
        $archivedMembershipContract = MembershipContract::factory()->create(['holder_id' => $parent->id]);
        Member::factory()->for($child, 'contact')->for($contract, 'contract')
            ->create(['joined_at' => '2025-03-01']);
        Member::factory()->for($child, 'contact')->for($previousContract, 'contract')
            ->create(['joined_at' => '2020-07-01', 'left_at' => '2023-12-31']);
        $archived = Member::factory()->for($child, 'contact')->for($archivedMembershipContract, 'contract')
            ->create(['joined_at' => '2019-01-01']);
        $archived->delete();

        $page = Livewire::test(ListContacts::class)
            ->assertTableColumnStateSet('has_contract', true, $parent)
            ->assertTableColumnStateSet('has_contract', true, $child)
            ->assertTableColumnFormattedStateSet('memberships_min_joined_at', '01.07.2020', $child)
            ->assertTableColumnStateSet('memberships_min_joined_at', null, $parent)
            ->assertTableColumnStateSet('guardians_exists', true, $child)
            ->assertTableColumnStateSet('dependants_exists', false, $child)
            ->assertTableColumnStateSet('dependants_exists', true, $parent)
            ->assertTableColumnStateSet('guardians_exists', false, $parent);

        $this->assertSame(
            ['last_name', 'first_name', 'birth_date', 'email', 'city', 'user.email'],
            array_keys($page->instance()->getTable()->getVisibleColumns()),
        );

        $columns = $page->get('tableColumns');
        foreach ($columns as &$column) {
            $column['isToggled'] = true;
        }
        unset($column);

        $page->call('applyTableColumnManager', $columns);

        $this->assertCount(12, $page->instance()->getTable()->getVisibleColumns());
    }

    public function test_soft_deleted_assignments_are_excluded_and_existing_contact_trash_filter_still_works(): void
    {
        $holder = Contact::factory()->create();
        $member = Contact::factory()->create();
        $archivedContract = MembershipContract::factory()->create(['holder_id' => $holder->id]);
        $archivedContract->delete();
        $membership = Member::factory()->for($member, 'contact')->create();
        $membership->delete();
        $deleted = Contact::factory()->create();
        $deleted->delete();
        $member->guardians()->attach($deleted, ['is_household' => false]);

        Livewire::test(ListContacts::class)
            ->filterTable('has_contract', false)
            ->assertCanSeeTableRecords([$holder, $member])
            ->assertCanNotSeeTableRecords([$deleted])
            ->assertTableColumnStateSet('guardians_exists', false, $member)
            ->filterTable('trashed', true)
            ->assertCanSeeTableRecords([$holder, $member, $deleted]);
    }

    public function test_new_column_states_do_not_issue_per_contact_relationship_queries(): void
    {
        $contacts = Contact::factory()->count(5)->create();
        $page = Livewire::test(ListContacts::class);
        $records = $page->instance()->getFilteredTableQuery()->get();
        DB::enableQueryLog();

        try {
            foreach ($records as $record) {
                foreach (['has_contract', 'user.roles.name', 'age', 'memberships_min_joined_at', 'guardians_exists', 'dependants_exists'] as $name) {
                    $column = $page->instance()->getTable()->getColumn($name);
                    $column->record($record)->clearCachedState();
                    $column->getState();
                }
            }

            $this->assertSame([], DB::getQueryLog());
            $this->assertCount($contacts->count(), $records);
        } finally {
            DB::disableQueryLog();
        }
    }

    public function test_plain_member_cannot_access_new_roles_and_relationship_columns(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('Nutzer'));

        $this->get('/admin/contacts')->assertForbidden();
        Livewire::test(ListContacts::class)->assertForbidden();
    }
}
