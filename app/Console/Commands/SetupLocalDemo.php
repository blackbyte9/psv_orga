<?php

namespace App\Console\Commands;

use App\Support\LocalDemoDatabase;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('demo:setup')]
#[Description('Migrate and seed only the isolated local SQLite demo database')]
class SetupLocalDemo extends Command
{
    public function handle(LocalDemoDatabase $database): int
    {
        $path = $database->assertSafe();

        if (! is_file($path) && ! touch($path)) {
            throw new RuntimeException('The local demo SQLite file could not be created.');
        }

        if (blank(config('app.key')) && $this->call('key:generate') !== self::SUCCESS) {
            return self::FAILURE;
        }

        if ($this->call('migrate') !== self::SUCCESS) {
            return self::FAILURE;
        }

        return $this->call('db:seed', ['--class' => LocalDemoSeeder::class]);
    }
}
