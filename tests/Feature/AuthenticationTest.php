<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'username' => 'testuser1',
            'profile_name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'age' => 25,
            'gender' => 'other',
            'phone_number' => '5551234567',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/chats');
    }

    public function test_reserved_usernames_are_rejected(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'username' => 'admin',
            'profile_name' => 'Test User',
            'email' => 'test2@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'age' => 25,
            'gender' => 'other',
            'phone_number' => '5551234567',
        ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/chats');
    }

    public function test_suspended_users_cannot_authenticate(): void
    {
        $user = User::factory()->create(['is_suspended' => true]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }
}
