<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\MembershipContract;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipContract>
 */
class MembershipContractFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contract_number' => fake()->unique()->numerify('V-#####'),
            'holder_id' => Contact::factory(),
            'is_family' => false,
            'starts_at' => fake()->dateTimeBetween('-5 years', '-1 month'),
        ];
    }

    public function family(): static
    {
        return $this->state(fn (): array => ['is_family' => true]);
    }
}
