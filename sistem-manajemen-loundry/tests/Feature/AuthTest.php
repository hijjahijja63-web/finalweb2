<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test user registration successfully.
     */
    public function test_user_can_register_successfully(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@laundry.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'pelanggan',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'role',
                        'created_at',
                        'updated_at',
                    ]
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Registrasi berhasil.',
                'data' => [
                    'user' => [
                        'name' => 'Budi Santoso',
                        'email' => 'budi@laundry.com',
                        'role' => 'pelanggan',
                    ]
                ]
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'budi@laundry.com',
            'role' => 'pelanggan',
        ]);
    }

    /**
     * Test user registration validation failure.
     */
    public function test_user_registration_validation_failure(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => '123',
            'password_confirmation' => 'abc',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => [
                    'name',
                    'email',
                    'password',
                ]
            ])
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Test user login successfully.
     */
    public function test_user_can_login_successfully(): void
    {
        $user = User::factory()->create([
            'email' => 'kasir@laundry.com',
            'password' => bcrypt('password'),
            'role' => 'kasir',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'kasir@laundry.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'role',
                    ]
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Login berhasil.',
                'data' => [
                    'user' => [
                        'email' => 'kasir@laundry.com',
                        'role' => 'kasir',
                    ]
                ]
            ]);
    }

    /**
     * Test user login with invalid credentials.
     */
    public function test_user_login_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'admin@laundry.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'admin@laundry.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => [
                    'email',
                ]
            ])
            ->assertJson([
                'success' => false,
                'message' => 'Kredensial login salah.',
            ]);
    }

    /**
     * Test access profile page (me).
     */
    public function test_user_can_get_current_user_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Admin Laundry',
            'email' => 'admin@laundry.com',
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/me');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Data user berhasil diambil.',
                'data' => [
                    'name' => 'Admin Laundry',
                    'email' => 'admin@laundry.com',
                    'role' => 'admin',
                ]
            ]);
    }

    /**
     * Test access profile page without being authenticated.
     */
    public function test_user_cannot_access_profile_without_token(): void
    {
        $response = $this->getJson('/api/me');

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Sesi login tidak valid atau telah berakhir.',
            ]);
    }

    /**
     * Test logout successfully.
     */
    public function test_user_can_logout_successfully(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logout berhasil.',
            ]);
    }
}
