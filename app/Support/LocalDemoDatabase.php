<?php

namespace App\Support;

use App\Enums\MembershipCategory;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LocalDemoDatabase
{
    public const ADMIN_EMAIL = 'admin@demo.example.invalid';

    public const CONTACT_EMAILS = [
        'einzel@demo.example.invalid',
        'familie@demo.example.invalid',
        'kind@demo.example.invalid',
    ];

    public function assertSafe(): string
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo setup requires APP_ENV=local; production and testing are not allowed.');
        }

        $name = DB::getDefaultConnection();

        if (filled(config("database.connections.{$name}.url"))) {
            throw new RuntimeException('Demo setup requires SQLite without DB_URL.');
        }

        $connection = DB::connection();

        if ($connection->getDriverName() !== 'sqlite' || filled($connection->getConfig('url'))) {
            throw new RuntimeException('Demo setup requires SQLite without DB_URL.');
        }

        $database = $connection->getDatabaseName();
        $database = str_starts_with($database, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:[\\\\\/]/', $database)
            ? $database
            : base_path($database);
        $directory = realpath(database_path());
        $expected = $directory.DIRECTORY_SEPARATOR.'demo.sqlite';
        $resolved = realpath($database);

        if ($resolved === false) {
            $resolved = realpath(dirname($database)).DIRECTORY_SEPARATOR.basename($database);
        }

        if ($directory === false || $resolved !== $expected) {
            throw new RuntimeException('Demo setup only accepts the local database/demo.sqlite file; no other database is allowed.');
        }

        if (! is_file($database)) {
            return $database;
        }

        $allowed = [
            'users' => ['email', [self::ADMIN_EMAIL, ...self::CONTACT_EMAILS]],
            'contacts' => ['email', self::CONTACT_EMAILS],
            'membership_contracts' => ['contract_number', ['DEMO-SINGLE', 'DEMO-FAMILY']],
            'members' => ['member_number', ['DEMO-001', 'DEMO-002', 'DEMO-003']],
            'membership_types' => ['name', array_map(fn (MembershipCategory $category): string => $category->label(), MembershipCategory::cases())],
        ];

        foreach ($allowed as $table => [$column, $values]) {
            if (! $connection->getSchemaBuilder()->hasTable($table)) {
                continue;
            }

            if (! $connection->getSchemaBuilder()->hasColumn($table, $column)
                || $connection->table($table)->where(fn (Builder $query) => $query->whereNull($column)->orWhereNotIn($column, $values))->exists()) {
                throw new RuntimeException("Demo setup refused: {$table} contains data outside the synthetic demo dataset.");
            }
        }

        return $database;
    }
}
