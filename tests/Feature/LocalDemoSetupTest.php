<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Member;
use App\Models\MembershipContract;
use App\Models\MembershipType;
use App\Models\User;
use App\Support\LocalDemoDatabase;
use Database\Seeders\LocalDemoSeeder;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LocalDemoSetupTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = storage_path('framework/testing/demo-'.Str::uuid());
        File::ensureDirectoryExists($this->directory);
        File::copyDirectory(database_path('migrations'), $this->directory.DIRECTORY_SEPARATOR.'migrations');
        $this->app->useDatabasePath($this->directory);
        $this->app['env'] = 'local';
        config([
            'app.env' => 'local',
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => $this->directory.DIRECTORY_SEPARATOR.'demo.sqlite',
        ]);
        DB::purge('sqlite');
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_fresh_setup_is_repeatable_and_generated_admin_can_sign_in(): void
    {
        $this->assertSame(0, Artisan::call('demo:setup'));
        preg_match('/Admin password: (\S+)/', Artisan::output(), $match);
        $this->assertNotEmpty($match[1] ?? null);
        $firstPassword = $match[1];
        $ids = User::pluck('id', 'email')->all();

        $this->assertSame(0, Artisan::call('demo:setup'));
        preg_match('/Admin password: (\S+)/', Artisan::output(), $match);
        $password = $match[1];

        $this->assertSame($ids, User::pluck('id', 'email')->all());
        $this->assertSame(4, User::count());
        $this->assertSame(3, Contact::count());
        $this->assertSame(2, MembershipContract::count());
        $this->assertSame(3, Member::count());
        $this->assertSame(6, MembershipType::count());
        $this->assertEqualsCanonicalizing(['Admin', 'Verwaltung', 'Nutzer', 'Gast'], Role::pluck('name')->all());

        $family = MembershipContract::where('contract_number', 'DEMO-FAMILY')->firstOrFail();
        $single = MembershipContract::where('contract_number', 'DEMO-SINGLE')->firstOrFail();
        $child = Contact::where('email', LocalDemoDatabase::CONTACT_EMAILS[2])->firstOrFail();
        $this->assertTrue($family->is_family);
        $this->assertFalse($single->is_family);
        $this->assertCount(2, $family->members);
        $this->assertCount(1, $single->members);
        $this->assertSame($family->holder_id, $child->guardians->sole()->id);
        $this->assertTrue((bool) $child->guardians->sole()->pivot->is_household);
        $this->assertTrue($child->user->hasRole('Nutzer'));

        $admin = User::where('email', LocalDemoDatabase::ADMIN_EMAIL)->firstOrFail();
        $this->assertTrue(Hash::check($password, $admin->password));
        $this->assertFalse(Hash::check($firstPassword, $admin->password));
        $this->get('/admin/login')->assertOk();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(Login::class)
            ->set('data.email', $admin->email)
            ->set('data.password', $password)
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin/contacts')->assertOk();
        $this->get('/admin/membership-contracts')->assertOk();
        $this->get('/admin/users')->assertOk();
    }

    #[DataProvider('unsafeTargets')]
    public function test_setup_rejects_unsafe_configuration_before_creating_a_database(string $target): void
    {
        match ($target) {
            'production', 'testing' => $this->app['env'] = $target,
            'mysql' => config(['database.default' => 'mysql']),
            'url' => config(['database.connections.sqlite.url' => 'sqlite:///:memory:']),
            'memory' => config(['database.connections.sqlite.database' => ':memory:']),
            'other-file' => config(['database.connections.sqlite.database' => $this->directory.DIRECTORY_SEPARATOR.'live.sqlite']),
        };

        $this->expectException(RuntimeException::class);

        try {
            Artisan::call('demo:setup');
        } finally {
            $this->assertFileDoesNotExist($this->directory.DIRECTORY_SEPARATOR.'demo.sqlite');
            $this->assertFileDoesNotExist($this->directory.DIRECTORY_SEPARATOR.'live.sqlite');
        }
    }

    public static function unsafeTargets(): array
    {
        return array_map(fn (string $target): array => [$target], [
            'production', 'testing', 'mysql', 'url', 'memory', 'other-file',
        ]);
    }

    public function test_direct_seeding_cannot_bypass_the_production_guard_with_force(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('requires APP_ENV=local');

        Artisan::call('db:seed', ['--class' => LocalDemoSeeder::class, '--force' => true]);
    }

    public function test_existing_non_demo_data_is_not_changed_by_setup(): void
    {
        $path = $this->directory.DIRECTORY_SEPARATOR.'demo.sqlite';
        touch($path);
        $this->assertSame(0, Artisan::call('migrate'));
        $user = User::factory()->create(['email' => 'existing@example.invalid']);
        $hash = hash_file('sha256', $path);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('users contains data outside');

        try {
            Artisan::call('demo:setup');
        } finally {
            $this->assertSame($hash, hash_file('sha256', $path));
            $this->assertSame([$user->id], User::pluck('id')->all());
            $this->assertSame(0, Role::count());
        }
    }

    public function test_legacy_members_are_rejected_before_the_restructuring_migration(): void
    {
        touch($this->directory.DIRECTORY_SEPARATOR.'demo.sqlite');
        DB::statement('CREATE TABLE members (id INTEGER PRIMARY KEY, member_number TEXT)');
        DB::table('members')->insert(['member_number' => 'EXISTING-001']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('members contains data outside');

        try {
            Artisan::call('demo:setup');
        } finally {
            $this->assertSame('EXISTING-001', DB::table('members')->sole()->member_number);
            $this->assertFalse(DB::getSchemaBuilder()->hasTable('migrations'));
        }
    }
}
