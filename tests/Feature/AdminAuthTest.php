<?php

namespace Tests\Feature;

use App\Enums\RoleEnums;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private string $testPassword = 'password123!';

    protected function setUp(): void
    {
        parent::setUp();

        User::create([
            'name' => 'KLG Admin',
            'username' => 'admin',
            'email' => 'admin@klgautos.com',
            'password' => Hash::make($this->testPassword),
            'role' => RoleEnums::SuperAdministrator->value,
        ]);
    }

    public function test_admin_can_login_with_username_and_password(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => $this->testPassword,
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_admin_can_login_with_email_and_password(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin@klgautos.com',
            'password' => $this->testPassword,
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_invalid_login_credentials_fail(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_admin_can_login_with_remember_me(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => $this->testPassword,
            'remember' => true,
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('username', 'admin')->first();
        $this->assertNotNull($user->remember_token);
        $response->assertCookie(Auth::guard()->getRecallerName());
    }
}
