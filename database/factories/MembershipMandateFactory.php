<?php

namespace Database\Factories;

use App\Models\MembershipContract;
use App\Models\MembershipMandate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipMandate>
 */
class MembershipMandateFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'membership_contract_id' => MembershipContract::factory(),
            'account_holder' => 'Synthetischer Kontoinhaber',
            'iban' => 'DE00000000000000000000',
            'bic' => null,
            'mandate_reference' => fake()->unique()->numerify('TEST-MANDAT-#####'),
            'signed_at' => '2026-01-01',
            'evidence_reference' => 'Synthetisches Papierarchiv / Testbeleg',
        ];
    }
}
