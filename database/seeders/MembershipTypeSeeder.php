<?php

namespace Database\Seeders;

use App\Enums\MembershipCategory;
use App\Models\MembershipType;
use Illuminate\Database\Seeder;

class MembershipTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (MembershipCategory::cases() as $category) {
            MembershipType::firstOrCreate(
                ['name' => $category->label()],
                ['category' => $category, 'annual_fee_cents' => 0, 'vat_rate' => 0, 'is_active' => true],
            );
        }
    }
}
