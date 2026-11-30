<?php

// Optional integration check: creates and removes only its own random scratch database.
require __DIR__.'/../vendor/autoload.php';

use App\Models\Tutorial;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

if (! in_array('--allow-temporary-database', $argv, true)) {
    fwrite(STDERR, "Pass --allow-temporary-database to permit creating and removing a scratch MySQL database.\n");
    exit(1);
}

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$originalEnvHash = hash_file('sha256', base_path('.env'));
$name = 'instawebs_verify_'.bin2hex(random_bytes(6));
$connection = DB::connection('mysql')->getConfig();
unset($connection['name']);
$connection['url'] = null;
$connection['database'] = '';
config(['database.connections.verification_server' => $connection]);
$server = DB::connection('verification_server');
$created = false;
$exit = 1;

function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
    echo "PASS: {$message}\n";
}

function rejects(callable $operation, string $message): void
{
    try {
        $operation();
    } catch (QueryException) {
        check(true, $message);

        return;
    }
    throw new RuntimeException($message);
}

try {
    $server->statement("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    $connection['database'] = $name;
    config(['database.connections.verification' => $connection]);
    DB::setDefaultConnection('verification');
    check(DB::connection()->getName() === 'verification' && DB::connection()->getDatabaseName() === $name, 'Migration connection is the scratch database');

    check(Artisan::call('migrate', ['--database' => 'verification', '--force' => true]) === 0, 'Actual migrations run on an empty MySQL database');
    $base = [
        'youtube_video_id' => 'dQw4w9WgXcQ', 'title' => 'Verification tutorial',
        'thumbnail_url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg',
        'feature' => 'Products', 'screen_key' => 'add_product', 'platform' => 'app', 'language' => 'en',
    ];
    $first = Tutorial::create($base);
    $second = Tutorial::create(array_merge($base, ['replaces_id' => $first->id]));
    check($first->fresh()->status === 'draft' && $first->fresh()->health_status === 'unknown', 'Draft and unknown database defaults');
    rejects(fn () => Tutorial::create(array_merge($base, ['replaces_id' => $first->id])), 'Unique direct successor constraint');
    rejects(fn () => Tutorial::create(array_merge($base, ['replaces_id' => 999999])), 'Self-reference foreign key');
    rejects(fn () => $first->delete(), 'Historical predecessor cannot be deleted while referenced');
    rejects(fn () => Tutorial::create(array_merge($base, ['platform' => 'desktop'])), 'MySQL platform enum constraint');
    rejects(fn () => Tutorial::create(array_merge($base, ['status' => 'invalid'])), 'MySQL publication enum constraint');
    rejects(fn () => Tutorial::create(array_merge($base, ['health_status' => 'invalid'])), 'MySQL health enum constraint');

    $password = bin2hex(random_bytes(16));
    $environment = [
        'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => $name, 'DB_URL' => '',
        'DB_HOST' => (string) $connection['host'], 'DB_PORT' => (string) $connection['port'],
        'DB_USERNAME' => (string) $connection['username'], 'DB_PASSWORD' => (string) $connection['password'],
        'APP_KEY' => config('app.key') ?: 'base64:'.base64_encode(random_bytes(32)),
        'ADMIN_NAME' => 'Verification admin', 'ADMIN_EMAIL' => 'verification@example.test', 'ADMIN_PASSWORD' => $password,
    ];
    for ($run = 1; $run <= 2; $run++) {
        $process = Process::fromShellCommandline('composer setup --no-interaction', base_path(), $environment);
        $process->setTimeout(300);
        $process->run(function (string $type, string $output): void {
            echo $output;
        });
        if (! $process->isSuccessful()) {
            throw new RuntimeException('Composer setup failed in the isolated database.');
        }
        check(true, "composer setup completed successfully (run {$run})");
        $admin = User::where('email', 'verification@example.test')->sole();
        if ($run === 1) {
            $passwordHash = $admin->password;
            $environment['ADMIN_PASSWORD'] = bin2hex(random_bytes(16));
        } else {
            check($passwordHash === $admin->password, 'Setup preserves existing administrator password');
        }
    }
    check(User::count() === 1, 'Setup does not duplicate administrators');
    check(Tutorial::count() === 2, 'Setup preserves existing tutorial records');
    check($originalEnvHash === hash_file('sha256', base_path('.env')), 'Existing .env and application key remain unchanged');
    $exit = 0;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Verification failed: '.$exception->getMessage()."\n");
} finally {
    DB::disconnect('verification');
    if ($created) {
        $server->statement("DROP DATABASE `{$name}`");
        echo "Removed the scratch verification database.\n";
    }
}
exit($exit);
