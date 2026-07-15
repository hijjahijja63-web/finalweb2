<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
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
     * Test admin can view registered customers.
     */
    public function test_admin_can_list_customers(): void
    {
        // Create additional customers
        User::factory()->create(['name' => 'Budi Santoso', 'role' => 'pelanggan']);
        User::factory()->create(['name' => 'Siti Aminah', 'role' => 'pelanggan']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/customers');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => ['id', 'name', 'email', 'role', 'created_at', 'updated_at']
                ]
            ])
            // We created 1 pelanggan in setUp + 2 here = 3 total customers
            ->assertJsonCount(3, 'data');
    }

    /**
     * Test kasir can view registered customers.
     */
    public function test_kasir_can_list_customers(): void
    {
        User::factory()->create(['name' => 'Budi Santoso', 'role' => 'pelanggan']);

        $response = $this->actingAs($this->kasir, 'sanctum')
            ->getJson('/api/customers');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    /**
     * Test pelanggan cannot view registered customers list.
     */
    public function test_pelanggan_cannot_list_customers(): void
    {
        $response = $this->actingAs($this->pelanggan, 'sanctum')
            ->getJson('/api/customers');

        $response->assertStatus(403);
    }

    /**
     * Test guest cannot view registered customers list.
     */
    public function test_guest_cannot_list_customers(): void
    {
        $response = $this->getJson('/api/customers');

        $response->assertStatus(401);
    }

    /**
     * Test searching customers by name.
     */
    public function test_can_search_customers_by_name(): void
    {
        User::factory()->create(['name' => 'Budi Santoso', 'role' => 'pelanggan']);
        User::factory()->create(['name' => 'Siti Aminah', 'role' => 'pelanggan']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/customers?search=Budi');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Budi Santoso');
    }
}
