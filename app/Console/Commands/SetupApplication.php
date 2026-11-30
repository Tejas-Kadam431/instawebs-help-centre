<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SetupApplication extends Command
{
    protected $signature = 'app:setup';

    protected $description = 'Safely prepare the application and configured administrator';

    public function handle(): int
    {
        $email = strtolower(trim((string) config('admin.email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Set ADMIN_EMAIL and ADMIN_PASSWORD (at least 12 characters) in .env, then rerun composer setup.');

            return self::FAILURE;
        }

        $existing = Schema::hasTable('users') && User::where('email', $email)->exists();
        if (! $existing && strlen((string) config('admin.password')) < 12) {
            $this->error('Set ADMIN_PASSWORD to at least 12 characters in .env, then rerun composer setup.');

            return self::FAILURE;
        }

        if (! config('app.key')) {
            $this->call('key:generate', ['--force' => true]);
            if (! config('app.key')) {
                $this->error('Application key generation failed. Ensure .env contains an APP_KEY= line.');

                return self::FAILURE;
            }
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        return $this->call('db:seed', ['--class' => 'AdminSeeder', '--force' => true]);
    }
}
