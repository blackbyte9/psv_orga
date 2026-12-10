<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\MembershipType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_number' => fake()->unique()->numerify('M-#####'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birth_date' => fake()->dateTimeBetween('-70 years', '-6 years'),
            'email' => fake()->safeEmail(),
            'street' => fake()->streetAddress(),
            'postal_code' => fake()->postcode(),
            'city' => fake()->city(),
            'membership_type_id' => MembershipType::factory(),
            'joined_at' => fake()->dateTimeBetween('-5 years', '-1 month'),
        ];
    }

    public function left(): static
    {
        return $this->state(fn (): array => ['left_at' => now()->subDay()]);
    }
}
