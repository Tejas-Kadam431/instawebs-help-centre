<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower(trim((string) config('admin.email')));
        if ($email && User::where('email', $email)->exists()) {
            $this->command?->info('Administrator already exists; credentials left unchanged.');

            return;
        }

        $data = Validator::make([
            'name' => config('admin.name'),
            'email' => $email,
            'password' => config('admin.password'),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'max:255'],
        ])->validate();

        User::create($data);
        $this->command?->info('Administrator created.');
    }
}
