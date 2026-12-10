<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('{"status":"method_not_allowed"}');
}

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$expectedHash = (string) env('DEPLOY_TOKEN_HASH');
$tokenHash = hash('sha256', (string) ($_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? ''));

if ($expectedHash === '' || ! hash_equals($expectedHash, $tokenHash)) {
    http_response_code(403);
    exit('{"status":"forbidden"}');
}

try {
    Artisan::call('migrate', ['--force' => true]);
    Artisan::call('db:seed', ['--class' => 'RolesAndPermissionsSeeder', '--force' => true]);
    Artisan::call('optimize:clear');
} catch (Throwable $exception) {
    report($exception);
    http_response_code(500);
    exit('{"status":"failed"}');
}

echo '{"status":"ready"}';
