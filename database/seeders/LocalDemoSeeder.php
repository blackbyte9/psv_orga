<?php

namespace Database\Seeders;

use App\Enums\MembershipCategory;
use App\Models\Contact;
use App\Models\Member;
use App\Models\MembershipContract;
use App\Models\MembershipType;
use App\Models\User;
use App\Support\LocalDemoDatabase;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        app(LocalDemoDatabase::class)->assertSafe();

        $password = Str::random(40);

        DB::transaction(function () use ($password): void {
            $this->call([RolesAndPermissionsSeeder::class, MembershipTypeSeeder::class]);

            $admin = User::updateOrCreate(
                ['email' => LocalDemoDatabase::ADMIN_EMAIL],
                ['name' => 'Demo Administrator', 'password' => $password],
            );
            $admin->forceFill(['email_verified_at' => now()])->save();
            $admin->syncRoles('Admin');

            $single = $this->contact(LocalDemoDatabase::CONTACT_EMAILS[0], 'Demo Einzel', 'Mitglied', '1990-01-01');
            $holder = $this->contact(LocalDemoDatabase::CONTACT_EMAILS[1], 'Demo Familie', 'Elternteil', '1985-01-01');
            $child = $this->contact(LocalDemoDatabase::CONTACT_EMAILS[2], 'Demo Familie', 'Kind', '2020-01-01');
            $child->guardians()->syncWithoutDetaching([
                $holder->id => ['relationship' => 'Elternteil', 'is_legal_guardian' => true, 'is_household' => true],
            ]);

            $adultType = MembershipType::where('category', MembershipCategory::ActiveAdult->value)->firstOrFail();
            $youthType = MembershipType::where('category', MembershipCategory::ActiveYouth->value)->firstOrFail();

            $singleContract = $this->contract('DEMO-SINGLE', $single, $adultType, false);
            $familyContract = $this->contract('DEMO-FAMILY', $holder, $adultType, true);

            foreach ([
                ['DEMO-001', $single, $singleContract, $adultType],
                ['DEMO-002', $holder, $familyContract, $adultType],
                ['DEMO-003', $child, $familyContract, $youthType],
            ] as [$number, $contact, $contract, $type]) {
                Member::firstOrCreate(['member_number' => $number], [
                    'contact_id' => $contact->id,
                    'membership_contract_id' => $contract->id,
                    'membership_type_id' => $type->id,
                    'joined_at' => '2026-01-01',
                    'notes' => 'Synthetic local demo membership.',
                ]);
            }
        });

        $this->command?->info('Local synthetic demo ready. The demo admin password has been renewed.');
        $this->command?->line('Admin email: '.LocalDemoDatabase::ADMIN_EMAIL);
        $this->command?->line('Admin password: '.$password);
    }

    private function contact(string $email, string $firstName, string $lastName, string $birthDate): Contact
    {
        return Contact::firstOrCreate(['email' => $email], [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'birth_date' => $birthDate,
            'street' => 'Demo-Strasse 1',
            'postal_code' => '00000',
            'city' => 'Demostadt',
            'notes' => 'Synthetic local demo contact.',
        ]);
    }

    private function contract(string $number, Contact $holder, MembershipType $type, bool $family): MembershipContract
    {
        return MembershipContract::firstOrCreate(['contract_number' => $number], [
            'holder_id' => $holder->id,
            'membership_type_id' => $type->id,
            'is_family' => $family,
            'starts_at' => '2026-01-01',
            'notes' => 'Synthetic local demo contract; no payment details.',
        ]);
    }
}
