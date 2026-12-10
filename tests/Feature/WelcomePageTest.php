<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_guest_sees_login_link(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Pferdesportverein Ulm/Neu-Ulm')
            ->assertSee('Anmelden')
            ->assertDontSee('Verwaltung');
    }

    public function test_user_with_admin_access_sees_management_link(): void
    {
        $user = User::factory()->create()->assignRole('Verwaltung');

        $this->actingAs($user)->get('/')->assertOk()->assertSee('Verwaltung');
    }

    public function test_plain_member_does_not_see_management_link(): void
    {
        $user = User::factory()->create()->assignRole('Nutzer');

        $this->actingAs($user)->get('/')->assertOk()->assertDontSee('Verwaltung');
    }

    public function test_only_management_roles_can_open_member_list(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('Nutzer'))
            ->get('/admin/contacts')->assertForbidden();

        $this->actingAs(User::factory()->create()->assignRole('Verwaltung'))
            ->get('/admin/contacts')->assertOk();
    }
}
