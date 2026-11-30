<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_routes_are_protected(): void
    {
        $this->get('/admin/tutorials')->assertRedirect('/login');
        $this->get('/admin/tutorials/create')->assertRedirect('/login');
        $this->get('/admin/tutorials/1/edit')->assertRedirect('/login');
        $this->post('/admin/tutorials', [])->assertRedirect('/login');
        $this->put('/admin/tutorials/1', [])->assertRedirect('/login');
        $this->postJson('/admin/youtube/metadata', [])->assertUnauthorized();
        $this->get('/register')->assertNotFound();
    }

    public function test_administrator_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.test', 'password' => 'a-long-test-password']);
        $this->get('/login')->assertOk();
        $sessionId = session()->getId();
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'a-long-test-password'])
            ->assertRedirect('/admin/tutorials');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());
        $token = session()->token();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNotSame($token, session()->token());
    }

    public function test_invalid_login_and_validation(): void
    {
        User::factory()->create(['email' => 'admin@example.test']);
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_login_is_rate_limited(): void
    {
        $this->freezeTime();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'blocked@example.test', 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'blocked@example.test', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Too many login attempts. Try again in 60 seconds.']);
    }

    public function test_admin_seeding_hashes_password_and_is_idempotent(): void
    {
        config(['admin.name' => 'Admin', 'admin.email' => 'ADMIN@example.test', 'admin.password' => 'test-password-long']);
        $this->seed(AdminSeeder::class);
        $admin = User::sole();
        $this->assertSame('admin@example.test', $admin->email);
        $this->assertTrue(Hash::check('test-password-long', $admin->password));
        config(['admin.password' => 'another-password']);
        $this->seed(AdminSeeder::class);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame($admin->password, $admin->fresh()->password);
    }
}
