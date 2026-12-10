<?php

header('Content-Type: application/json');

const DEPLOY_TOKEN_HASH = '__DEPLOY_TOKEN_HASH__';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('{"status":"method_not_allowed"}');
}

$tokenHash = hash('sha256', (string) ($_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? ''));

if (! hash_equals(DEPLOY_TOKEN_HASH, $tokenHash)) {
    http_response_code(403);
    exit('{"status":"forbidden"}');
}

set_time_limit(0);
ignore_user_abort(true);

try {
    $archivePath = __DIR__.'/release.zip';

    if (is_file($archivePath)) {
        $archive = new ZipArchive;

        if ($archive->open($archivePath) !== true || ! $archive->extractTo(__DIR__)) {
            throw new RuntimeException('Release archive could not be extracted.');
        }

        $archive->close();
        unlink($archivePath);
    }

    require __DIR__.'/vendor/autoload.php';

    $app = require __DIR__.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

    Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => 'RolesAndPermissionsSeeder', '--force' => true]);
    Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => 'MembershipTypeSeeder', '--force' => true]);
    Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => 'AdminUserSeeder', '--force' => true]);
    Illuminate\Support\Facades\Artisan::call('optimize:clear');
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode(['status' => 'failed', 'message' => $exception->getMessage()]);
    exit;
}

echo '{"status":"ready"}';
