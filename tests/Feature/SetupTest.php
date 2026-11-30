<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_requires_configured_administrator_credentials(): void
    {
        config(['admin.email' => null, 'admin.password' => null]);
        $this->artisan('app:setup')->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_setup_generates_a_missing_key_and_preserves_it_on_rerun(): void
    {
        $directory = storage_path('framework/testing/setup-'.Str::random(12));
        mkdir($directory, 0755, true);
        file_put_contents($directory.'/.env', "APP_KEY=\n");
        $originalPath = $this->app->environmentPath();
        $originalFile = $this->app->environmentFile();
        $this->app->useEnvironmentPath($directory)->loadEnvironmentFrom('.env');
        config([
            'app.key' => '',
            'admin.name' => 'Setup administrator',
            'admin.email' => 'setup@example.test',
            'admin.password' => 'setup-test-password',
        ]);

        try {
            $this->artisan('app:setup')->assertSuccessful();
            $key = config('app.key');
            $this->assertNotEmpty($key);
            $environment = file_get_contents($directory.'/.env');
            $this->assertStringContainsString($key, $environment);
            $password = User::sole()->password;
            $this->artisan('app:setup')->assertSuccessful();
            $this->assertSame($key, config('app.key'));
            $this->assertSame($environment, file_get_contents($directory.'/.env'));
            $this->assertSame($password, User::sole()->password);
        } finally {
            $this->app->useEnvironmentPath($originalPath)->loadEnvironmentFrom($originalFile);
            unlink($directory.'/.env');
            rmdir($directory);
        }
    }
}
