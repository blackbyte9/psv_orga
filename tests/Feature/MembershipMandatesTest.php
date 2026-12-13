<?php

namespace Tests\Feature;

use App\Enums\MandateStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\MembershipContracts\Pages\CreateMembershipContract;
use App\Filament\Resources\MembershipContracts\Pages\EditMembershipContract;
use App\Filament\Resources\MembershipContracts\Pages\ListMembershipContracts;
use App\Filament\Resources\MembershipContracts\RelationManagers\MandatesRelationManager;
use App\Models\Contact;
use App\Models\MembershipContract;
use App\Models\MembershipMandate;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MembershipMandatesTest extends TestCase
{
    use RefreshDatabase;

    private User $board;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 12, 13)->startOfDay());
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->board = User::factory()->create()->assignRole('Verwaltung');
        $this->actingAs($this->board);
    }

    public function test_verified_consent_is_for_one_contract_and_independent_account_holder(): void
    {
        $contract = MembershipContract::factory()->family()->create(['payment_method' => PaymentMethod::DirectDebit]);
        $other = MembershipContract::factory()->family()->create(['holder_id' => $contract->holder_id, 'payment_method' => PaymentMethod::DirectDebit]);
        $mandate = MembershipMandate::factory()->for($contract, 'contract')->create();
        $contactsBefore = Contact::count();

        $mandate->activate($this->board);

        $this->assertTrue($mandate->isAuthorizedFor($contract));
        $this->assertFalse($mandate->isAuthorizedFor($other));
        $this->assertTrue($contract->fresh()->isDirectDebitAuthorized());
        $this->assertFalse($other->fresh()->isDirectDebitAuthorized());
        $this->assertSame($this->board->id, $mandate->verified_by);
        $this->assertSame($contactsBefore, Contact::count());
        $this->assertDatabaseCount('members', 0);
        $this->assertDatabaseCount('contact_partner', 0);
        $this->assertDatabaseCount('contact_guardian', 0);

        $otherMandate = MembershipMandate::factory()->for($other, 'contract')->create(['iban' => $mandate->iban]);
        $otherMandate->activate($this->board);

        $this->assertTrue($other->fresh()->isDirectDebitAuthorized());
        $contract->update(['payment_method' => PaymentMethod::BankTransfer]);
        $this->assertFalse($contract->fresh()->isDirectDebitAuthorized());
    }

    public function test_ui_can_create_verify_and_revoke_a_contract_specific_paper_mandate(): void
    {
        $contract = MembershipContract::factory()->create(['payment_method' => PaymentMethod::DirectDebit]);
        $other = MembershipContract::factory()->create();
        $data = MembershipMandate::factory()->make()->only(['account_holder', 'iban', 'bic', 'mandate_reference', 'signed_at', 'evidence_reference']);
        $data['signed_at'] = '2026-01-01';
        $data['membership_contract_id'] = $other->id;

        Livewire::test(MandatesRelationManager::class, ['ownerRecord' => $contract, 'pageClass' => EditMembershipContract::class])
            ->callAction(TestAction::make('create')->table(), $data)
            ->assertHasNoFormErrors();

        $mandate = $contract->mandates()->sole();
        $this->assertSame(MandateStatus::Draft, $mandate->status);
        $this->assertFalse($contract->fresh()->isDirectDebitAuthorized());

        Livewire::test(MandatesRelationManager::class, ['ownerRecord' => $contract, 'pageClass' => EditMembershipContract::class])
            ->callAction(TestAction::make('activate')->table($mandate))
            ->assertNotified('Papiernachweis geprüft und freigegeben')
            ->assertActionHidden(TestAction::make('edit')->table($mandate))
            ->assertActionHidden(TestAction::make('delete')->table($mandate))
            ->mountAction(TestAction::make('view')->table($mandate))
            ->assertSchemaStateSet(['iban' => 'DE00000000000000000000']);

        $this->assertTrue($contract->fresh()->isDirectDebitAuthorized());

        Livewire::test(MandatesRelationManager::class, ['ownerRecord' => $contract, 'pageClass' => EditMembershipContract::class])
            ->callAction(TestAction::make('revoke')->table($mandate), ['revoked_at' => '2026-12-12'])
            ->assertHasNoFormErrors()
            ->assertNotified('Widerruf gespeichert');

        $this->assertFalse($contract->fresh()->isDirectDebitAuthorized());
        $this->assertSame('2026-12-12', $mandate->fresh()->revoked_at->toDateString());
        $this->assertNotNull($mandate->fresh()->verified_at);
    }

    public function test_cash_can_be_selected_saved_and_displayed_without_a_mandate(): void
    {
        $holder = Contact::factory()->create();

        Livewire::test(CreateMembershipContract::class)
            ->fillForm([
                'contract_number' => 'TEST-CASH',
                'holder_id' => $holder->id,
                'starts_at' => '2026-01-01',
                'payment_method' => 'cash',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $contract = MembershipContract::where('contract_number', 'TEST-CASH')->sole();
        $this->assertSame(PaymentMethod::Cash, $contract->payment_method);
        $this->assertFalse($contract->isDirectDebitAuthorized());
        $this->assertDatabaseCount('membership_mandates', 0);

        Livewire::test(EditMembershipContract::class, ['record' => $contract->id])
            ->assertFormSet(['payment_method' => 'cash']);
        Livewire::test(ListMembershipContracts::class)
            ->assertCanSeeTableRecords([$contract])
            ->assertSee('Bar');
    }

    public function test_switching_to_cash_disables_debit_without_deleting_existing_mandate_evidence(): void
    {
        $contract = MembershipContract::factory()->create(['payment_method' => PaymentMethod::DirectDebit]);
        $mandate = MembershipMandate::factory()->for($contract, 'contract')->create();
        $mandate->activate($this->board);
        $before = $mandate->fresh()->getAttributes();
        $this->assertTrue($contract->fresh()->isDirectDebitAuthorized());

        Livewire::test(EditMembershipContract::class, ['record' => $contract->id])
            ->fillForm(['payment_method' => 'cash'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(PaymentMethod::Cash, $contract->fresh()->payment_method);
        $this->assertFalse($contract->fresh()->isDirectDebitAuthorized());
        $this->assertSame($before, $mandate->fresh()->getAttributes());
        $this->assertDatabaseCount('membership_mandates', 1);
    }

    #[TestWith(['account_holder'])]
    #[TestWith(['iban'])]
    #[TestWith(['mandate_reference'])]
    #[TestWith(['signed_at'])]
    #[TestWith(['evidence_reference'])]
    public function test_incomplete_evidence_is_not_released(string $missing): void
    {
        $contract = MembershipContract::factory()->create(['payment_method' => PaymentMethod::DirectDebit]);
        $mandate = MembershipMandate::factory()->for($contract, 'contract')->create([$missing => null]);

        Livewire::test(MandatesRelationManager::class, ['ownerRecord' => $contract, 'pageClass' => EditMembershipContract::class])
            ->callAction(TestAction::make('activate')->table($mandate))
            ->assertNotified('Mandat nicht freigegeben');

        $this->assertSame(MandateStatus::Draft, $mandate->fresh()->status);
        $this->assertNull($mandate->fresh()->verified_by);
        $this->assertFalse($contract->fresh()->isDirectDebitAuthorized());
    }

    public function test_signed_date_in_future_does_not_release_mandate(): void
    {
        $mandate = MembershipMandate::factory()->create(['signed_at' => '2026-12-14']);

        $this->expectException(ValidationException::class);

        try {
            $mandate->activate($this->board);
        } finally {
            $this->assertSame(MandateStatus::Draft, $mandate->fresh()->status);
        }
    }

    public function test_bank_change_does_not_reuse_consent_and_original_evidence_is_preserved(): void
    {
        $mandate = MembershipMandate::factory()->create();
        $mandate->activate($this->board);
        $before = $mandate->fresh()->getAttributes();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Geprüfte Nachweise bleiben unverändert');

        try {
            $mandate->update(['iban' => 'DE00000000000000000001']);
        } finally {
            $this->assertSame($before, $mandate->fresh()->getAttributes());
        }
    }

    public function test_bank_switch_requires_revoking_previous_evidence_and_new_verification(): void
    {
        $contract = MembershipContract::factory()->create(['payment_method' => PaymentMethod::DirectDebit]);
        $old = MembershipMandate::factory()->for($contract, 'contract')->create();
        $old->activate($this->board);
        $new = MembershipMandate::factory()->for($contract, 'contract')->create(['iban' => 'DE00000000000000000001']);

        Livewire::test(MandatesRelationManager::class, ['ownerRecord' => $contract, 'pageClass' => EditMembershipContract::class])
            ->callAction(TestAction::make('activate')->table($new))
            ->assertNotified('Mandat nicht freigegeben');

        $this->assertSame(MandateStatus::Draft, $new->fresh()->status);
        $old->revoke($this->board, today());
        $this->assertFalse($contract->fresh()->isDirectDebitAuthorized());
        $new->activate($this->board);

        $this->assertTrue($contract->fresh()->isDirectDebitAuthorized());
        $this->assertSame('DE00000000000000000000', $old->fresh()->iban);
        $this->assertSame(MandateStatus::Revoked, $old->fresh()->status);
        $this->assertDatabaseCount('membership_mandates', 2);
    }

    public function test_stale_draft_cannot_change_bank_data_after_verification(): void
    {
        $mandate = MembershipMandate::factory()->create();
        $staleDraft = $mandate->fresh();
        $mandate->activate($this->board);
        $this->expectException(ValidationException::class);

        try {
            $staleDraft->update(['iban' => 'DE00000000000000000001']);
        } finally {
            $this->assertSame('DE00000000000000000000', $mandate->fresh()->iban);
            $this->assertSame(MandateStatus::Active, $mandate->fresh()->status);
        }
    }

    public function test_stale_draft_cannot_delete_evidence_after_verification(): void
    {
        $mandate = MembershipMandate::factory()->create();
        $staleDraft = $mandate->fresh();
        $mandate->activate($this->board);
        $this->expectException(ValidationException::class);

        try {
            $staleDraft->delete();
        } finally {
            $this->assertModelExists($mandate);
            $this->assertSame(MandateStatus::Active, $mandate->fresh()->status);
        }
    }

    #[TestWith(['2025-12-31'])]
    #[TestWith(['2026-12-14'])]
    public function test_invalid_revocation_dates_preserve_active_evidence(string $date): void
    {
        $mandate = MembershipMandate::factory()->create();
        $mandate->activate($this->board);

        Livewire::test(MandatesRelationManager::class, ['ownerRecord' => $mandate->contract, 'pageClass' => EditMembershipContract::class])
            ->callAction(TestAction::make('revoke')->table($mandate), ['revoked_at' => $date])
            ->assertHasFormErrors(['revoked_at']);

        $this->assertSame(MandateStatus::Active, $mandate->fresh()->status);
    }

    public function test_revoked_mandate_cannot_be_reactivated_or_deleted(): void
    {
        $mandate = MembershipMandate::factory()->create();
        $mandate->activate($this->board);
        $mandate->revoke($this->board, today());

        $this->assertFalse($this->board->can('update', $mandate));
        $this->assertFalse($this->board->can('delete', $mandate));
        $this->expectException(ValidationException::class);

        $mandate->activate($this->board);
    }

    public function test_legacy_bank_data_survives_additive_upgrade_without_authorization(): void
    {
        $contract = MembershipContract::factory()->create([
            'account_holder' => 'Synthetischer Altinhaber',
            'iban' => 'DE00000000000000000000',
            'bic' => 'TESTDE00XXX',
            'mandate_reference' => 'LEGACY-TEST',
            'mandate_signed_at' => '2025-01-01',
        ]);
        $fields = ['account_holder', 'iban', 'bic', 'mandate_reference', 'mandate_signed_at'];
        $before = $contract->only($fields);
        $migration = require database_path('migrations\\2026_12_13_195022_add_payment_method_and_membership_mandates.php');
        $migration->down();

        $migration->up();

        $this->assertEquals($before, $contract->fresh()->only($fields));
        $this->assertNull($contract->fresh()->payment_method);
        $this->assertFalse($contract->fresh()->isDirectDebitAuthorized());
        $this->assertDatabaseCount('membership_mandates', 0);
        $this->get("/admin/membership-contracts/{$contract->id}/edit")->assertOk()
            ->assertSee('Bisherige Bank-/Mandatsangaben');
    }

    public function test_unchecked_legacy_or_corrupted_active_flag_is_not_authorization(): void
    {
        $contract = MembershipContract::factory()->create(['payment_method' => PaymentMethod::DirectDebit]);
        $mandate = MembershipMandate::factory()->for($contract, 'contract')->create();
        DB::table('membership_mandates')->where('id', $mandate->id)->update(['status' => 'active']);

        $this->assertFalse($contract->fresh()->isDirectDebitAuthorized());
    }

    public function test_plain_member_cannot_read_bank_data_or_verify_a_mandate(): void
    {
        $mandate = MembershipMandate::factory()->create();
        $plain = User::factory()->create()->assignRole('Nutzer');
        $this->actingAs($plain);

        $this->get("/admin/membership-contracts/{$mandate->membership_contract_id}/edit")->assertForbidden();
        Livewire::test(MandatesRelationManager::class, ['ownerRecord' => $mandate->contract, 'pageClass' => EditMembershipContract::class])
            ->assertForbidden();
        $this->assertFalse($plain->can('view', $mandate));
        $this->assertFalse($plain->can('create', MembershipMandate::class));
        $this->expectException(AuthorizationException::class);

        $mandate->activate($plain);
    }
}
