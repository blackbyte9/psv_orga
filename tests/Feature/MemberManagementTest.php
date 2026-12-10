<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MembershipType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_board_can_manage_members_but_plain_member_cannot(): void
    {
        $board = User::factory()->create()->assignRole('Vorstand');
        $plain = User::factory()->create()->assignRole('Mitglied');

        $this->assertTrue($board->can('create', Member::class));
        $this->assertFalse($plain->can('viewAny', Member::class));
    }

    public function test_member_activity_respects_join_and_leave_dates(): void
    {
        $member = Member::factory()->for(MembershipType::factory())->create([
            'joined_at' => '2024-03-01',
            'left_at' => '2025-06-30',
        ]);

        $this->assertFalse($member->isActiveOn(now()->setDate(2024, 2, 28)));
        $this->assertTrue($member->isActiveOn(now()->setDate(2025, 1, 1)));
        $this->assertFalse($member->isActiveOn(now()->setDate(2025, 7, 1)));
    }
}
