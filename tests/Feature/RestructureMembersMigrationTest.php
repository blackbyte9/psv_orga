<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class RestructureMembersMigrationTest extends TestCase
{
    private const RESTRUCTURE = '2026_12_11_000100_restructure_members_into_contacts_and_contracts';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');

        parent::tearDown();
    }

    #[DataProvider('legacyStates')]
    public function test_upgrade_preserves_all_legacy_data_and_schema_when_mapping_is_unresolved(bool $onlyArchived): void
    {
        $this->migrateLegacySchema();
        $typeId = DB::table('membership_types')->insertGetId([
            'name' => 'Synthetischer Altbeitrag',
            'annual_fee_cents' => 12345,
            'vat_rate' => 7,
            'is_active' => true,
        ]);
        foreach ([
            ['ALT-001', 'Erwachsen', '1980-02-03', null, null],
            ['ALT-002', 'Kind', '2015-04-05', null, null],
            ['ALT-003', 'Archiviert', null, '2025-11-30', '2025-12-01 10:00:00'],
        ] as [$number, $firstName, $birthDate, $leftAt, $deletedAt]) {
            DB::table('members')->insert([
                'member_number' => $number,
                'first_name' => $firstName,
                'last_name' => 'Testhaushalt',
                'birth_date' => $birthDate,
                'email' => 'shared@example.invalid',
                'phone' => null,
                'street' => 'Testweg 1',
                'postal_code' => '00000',
                'city' => 'Testort',
                'membership_type_id' => $typeId,
                'joined_at' => '2020-01-01',
                'left_at' => $leftAt,
                'wlsb_id' => 'SYNTHETIC-'.$number,
                'notes' => 'Synthetischer Altbestand ohne Vertragszuordnung',
                'created_at' => '2020-01-01 10:00:00',
                'updated_at' => '2025-12-01 10:00:00',
                'deleted_at' => $onlyArchived ? '2025-12-01 10:00:00' : $deletedAt,
            ]);
        }
        $before = $this->snapshot();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('legacy members exist (including soft-deleted records)');

        try {
            Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);
        } finally {
            $this->assertSame($before, $this->snapshot());
            $this->assertDatabaseMissing('migrations', ['migration' => self::RESTRUCTURE]);
        }
    }

    public static function legacyStates(): array
    {
        return [
            'active, child and archived members' => [false],
            'only soft-deleted members' => [true],
        ];
    }

    public function test_empty_legacy_database_upgrades_without_changing_existing_membership_types(): void
    {
        $this->migrateLegacySchema();
        $id = DB::table('membership_types')->insertGetId([
            'name' => 'Synthetischer Altbeitrag',
            'annual_fee_cents' => 12345,
            'vat_rate' => 7,
        ]);

        $this->assertSame(0, Artisan::call('migrate', ['--no-interaction' => true]));

        $this->assertDatabaseHas('membership_types', ['id' => $id, 'annual_fee_cents' => 12345, 'vat_rate' => 7]);
        $this->assertTrue(Schema::hasColumns('members', ['contact_id', 'membership_contract_id']));
        $this->assertTrue(Schema::hasColumn('membership_contracts', 'membership_type_id'));
        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('members', 0);
        $this->assertDatabaseCount('membership_contracts', 0);
    }

    #[DataProvider('unexpectedSchemas')]
    public function test_inconsistent_schema_is_rejected_before_any_schema_changes(string $state): void
    {
        $this->migrateLegacySchema();
        match ($state) {
            'missing-members' => Schema::drop('members'),
            'missing-legacy-field' => Schema::table('members', fn (Blueprint $table) => $table->renameColumn('first_name', 'unexpected_name')),
            'category' => Schema::table('membership_types', fn (Blueprint $table) => $table->string('category')->nullable()),
            default => Schema::create($state, fn (Blueprint $table) => $table->id()),
        };
        $before = $this->snapshot();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('unexpected or partially migrated schema');

        try {
            Artisan::call('migrate', ['--no-interaction' => true]);
        } finally {
            $this->assertSame($before, $this->snapshot());
        }
    }

    public static function unexpectedSchemas(): array
    {
        return [
            'missing source table' => ['missing-members'],
            'unexpected source columns' => ['missing-legacy-field'],
            'existing category' => ['category'],
            'existing contacts' => ['contacts'],
            'existing guardians' => ['contact_guardian'],
            'existing contracts' => ['membership_contracts'],
        ];
    }

    public function test_fresh_installation_and_subsequent_migrate_preserve_new_model_records(): void
    {
        $this->assertSame(0, Artisan::call('migrate', ['--no-interaction' => true]));
        $contactId = DB::table('contacts')->insertGetId(['first_name' => 'Test', 'last_name' => 'Kontakt']);
        $typeId = DB::table('membership_types')->insertGetId(['name' => 'Testbeitrag']);
        $contractId = DB::table('membership_contracts')->insertGetId([
            'contract_number' => 'SYNTHETIC-001',
            'holder_id' => $contactId,
            'membership_type_id' => $typeId,
            'starts_at' => '2026-01-01',
        ]);
        DB::table('members')->insert([
            'member_number' => 'SYNTHETIC-001',
            'contact_id' => $contactId,
            'membership_contract_id' => $contractId,
            'membership_type_id' => $typeId,
            'joined_at' => '2026-01-01',
        ]);
        $before = $this->snapshot();

        $this->assertSame(0, Artisan::call('migrate', ['--no-interaction' => true]));

        $this->assertSame($before, $this->snapshot());
        $this->assertDatabaseHas('members', ['contact_id' => $contactId, 'membership_contract_id' => $contractId]);
        $this->assertDatabaseHas('membership_contracts', ['id' => $contractId, 'holder_id' => $contactId]);
    }

    public function test_rollback_of_restructuring_refuses_to_delete_new_model_data(): void
    {
        $this->migrateLegacySchema();
        $this->assertSame(0, Artisan::call('migrate', [
            '--path' => 'database/migrations/'.self::RESTRUCTURE.'.php',
            '--no-interaction' => true,
        ]));
        DB::table('contacts')->insert(['first_name' => 'Test', 'last_name' => 'Bleibt']);
        $before = $this->snapshot();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('cannot be safely reversed');

        try {
            Artisan::call('migrate:rollback', ['--step' => 1, '--no-interaction' => true]);
        } finally {
            $this->assertSame($before, $this->snapshot());
        }
    }

    private function migrateLegacySchema(): void
    {
        $paths = collect(File::files(database_path('migrations')))
            ->filter(fn (\SplFileInfo $file): bool => $file->getBasename('.php') < self::RESTRUCTURE)
            ->map(fn (\SplFileInfo $file): string => $file->getPathname())
            ->values()
            ->all();

        $this->assertSame(0, Artisan::call('migrate', ['--path' => $paths, '--realpath' => true, '--no-interaction' => true]));
    }

    /**
     * @return array{schema: array<string, string|null>, rows: array<string, array<int, array<string, mixed>>>}
     */
    private function snapshot(): array
    {
        $tables = Schema::getTableListing();
        sort($tables);
        $rows = [];
        foreach ($tables as $table) {
            $rows[$table] = DB::table($table)->get()->map(fn (object $row): array => (array) $row)->all();
        }

        return [
            'schema' => DB::table('sqlite_master')->orderBy('name')->pluck('sql', 'name')->all(),
            'rows' => $rows,
        ];
    }
}
