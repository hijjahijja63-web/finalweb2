<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $kasir;
    protected User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->kasir = User::factory()->create(['role' => 'kasir']);
        $this->pelanggan = User::factory()->create(['role' => 'pelanggan']);
    }

    /**
     * Test admin can list users with pagination.
     */
    public function test_admin_can_list_users(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/users');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => ['id', 'name', 'email', 'role', 'created_at', 'updated_at']
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total']
            ]);
    }

    /**
     * Test kasir can list users (needed for searching customers).
     */
    public function test_kasir_can_list_users(): void
    {
        $response = $this->actingAs($this->kasir, 'sanctum')
            ->getJson('/api/users');

        $response->assertStatus(200);
    }

    /**
     * Test pelanggan cannot list users.
     */
    public function test_pelanggan_cannot_list_users(): void
    {
        $response = $this->actingAs($this->pelanggan, 'sanctum')
            ->getJson('/api/users');

        $response->assertStatus(403);
    }

    /**
     * Test admin can filter users by role.
     */
    public function test_admin_can_filter_users_by_role(): void
    {
        User::factory()->count(2)->create(['role' => 'pelanggan']);
        User::factory()->count(1)->create(['role' => 'kasir']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/users?role=pelanggan');

        $response->assertStatus(200);
        
        // Count pelanggan: 2 created + 1 from setUp = 3 pelanggan
        $data = $response->json('data');
        foreach ($data as $user) {
            $this->assertEquals('pelanggan', $user['role']);
        }
    }

    /**
     * Test admin can search users.
     */
    public function test_admin_can_search_users(): void
    {
        User::factory()->create(['name' => 'John Doe Unique', 'email' => 'john@unique.com']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/users?search=John Doe Unique');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'John Doe Unique');
    }

    /**
     * Test admin can create a user.
     */
    public function test_admin_can_create_user(): void
    {
        $payload = [
            'name' => 'New Kasir',
            'email' => 'newkasir@laundry.com',
            'password' => 'password123',
            'role' => 'kasir',
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/users', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'New Kasir')
            ->assertJsonPath('data.email', 'newkasir@laundry.com')
            ->assertJsonPath('data.role', 'kasir');

        $this->assertDatabaseHas('users', [
            'email' => 'newkasir@laundry.com',
            'role' => 'kasir',
        ]);
    }

    /**
     * Test kasir cannot create a user.
     */
    public function test_kasir_cannot_create_user(): void
    {
        $payload = [
            'name' => 'New Kasir',
            'email' => 'newkasir@laundry.com',
            'password' => 'password123',
            'role' => 'kasir',
        ];

        $response = $this->actingAs($this->kasir, 'sanctum')
            ->postJson('/api/users', $payload);

        $response->assertStatus(403);
    }

    /**
     * Test admin can update a user.
     */
    public function test_admin_can_update_user(): void
    {
        $userToUpdate = User::factory()->create(['name' => 'Old Name', 'role' => 'pelanggan']);

        $payload = [
            'name' => 'Updated Name',
            'email' => $userToUpdate->email,
            'role' => 'kasir',
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/users/{$userToUpdate->id}", $payload);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.role', 'kasir');

        $this->assertDatabaseHas('users', [
            'id' => $userToUpdate->id,
            'name' => 'Updated Name',
            'role' => 'kasir',
        ]);
    }

    /**
     * Test admin can delete a user.
     */
    public function test_admin_can_delete_user(): void
    {
        $userToDelete = User::factory()->create();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/users/{$userToDelete->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('users', ['id' => $userToDelete->id]);
    }

    /**
     * Test admin cannot delete themselves.
     */
    public function test_admin_cannot_delete_themselves(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/users/{$this->admin->id}");

        $response->assertStatus(400);
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }
}
