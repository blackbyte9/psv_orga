<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Member;
use App\Models\MembershipContract;
use App\Models\MembershipType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'membership_contract_id' => MembershipContract::factory(),
            'contact_id' => Contact::factory(),
            'membership_type_id' => MembershipType::factory(),
            'member_number' => fake()->unique()->numerify('M-#####'),
            'joined_at' => fake()->dateTimeBetween('-5 years', '-1 month'),
        ];
    }

    public function left(): static
    {
        return $this->state(fn (): array => ['left_at' => now()->subDay()]);
    }
}
