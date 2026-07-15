<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\StockItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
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
     * Test public can view services.
     */
    public function test_anyone_can_list_services(): void
    {
        Service::factory()->create(['name' => 'Layanan A', 'price' => 5000]);
        Service::factory()->create(['name' => 'Layanan B', 'price' => 10000]);

        $response = $this->getJson('/api/services');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => ['id', 'name', 'unit', 'price', 'duration_hours']
                ]
            ])
            ->assertJsonCount(2, 'data');
    }

    /**
     * Test admin/kasir can create service.
     */
    public function test_admin_and_kasir_can_create_service(): void
    {
        $payload = [
            'name' => 'Cuci Premium',
            'unit' => 'kg',
            'price' => 15000,
            'duration_hours' => 6,
        ];

        // Kasir
        $response = $this->actingAs($this->kasir, 'sanctum')
            ->postJson('/api/services', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Cuci Premium');

        // Admin
        $payload['name'] = 'Cuci Super Premium';
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/services', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Cuci Super Premium');
    }

    /**
     * Test pelanggan cannot create service.
     */
    public function test_pelanggan_cannot_create_service(): void
    {
        $response = $this->actingAs($this->pelanggan, 'sanctum')
            ->postJson('/api/services', [
                'name' => 'Cuci Premium',
                'unit' => 'kg',
                'price' => 15000,
                'duration_hours' => 6,
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test admin/kasir can update service.
     */
    public function test_admin_and_kasir_can_update_service(): void
    {
        $service = Service::factory()->create(['name' => 'Cuci Biasa']);

        $response = $this->actingAs($this->kasir, 'sanctum')
            ->putJson("/api/services/{$service->id}", [
                'name' => 'Cuci Biasa Updated',
                'unit' => 'kg',
                'price' => 7000,
                'duration_hours' => 24,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Cuci Biasa Updated');
    }

    /**
     * Test admin/kasir can delete service.
     */
    public function test_admin_and_kasir_can_delete_service(): void
    {
        $service = Service::factory()->create();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/services/{$service->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    /**
     * Test stock accessibility.
     */
    public function test_stock_accessibility(): void
    {
        StockItem::factory()->create(['name' => 'Detergen', 'stock' => 10, 'min_stock' => 2]);

        // Pelanggan cannot view stock
        $response = $this->actingAs($this->pelanggan, 'sanctum')->getJson('/api/stock');
        $response->assertStatus(403);

        // Kasir can view stock
        $response = $this->actingAs($this->kasir, 'sanctum')->getJson('/api/stock');
        $response->assertStatus(200);

        // Admin can view stock
        $response = $this->actingAs($this->admin, 'sanctum')->getJson('/api/stock');
        $response->assertStatus(200);
    }

    /**
     * Test admin can create and edit stock, but kasir cannot.
     */
    public function test_only_admin_can_write_stock(): void
    {
        $payload = [
            'name' => 'Pewangi Sakura',
            'unit' => 'liter',
            'stock' => 10,
            'min_stock' => 2,
        ];

        // Kasir cannot create
        $response = $this->actingAs($this->kasir, 'sanctum')->postJson('/api/stock', $payload);
        $response->assertStatus(403);

        // Admin can create
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/stock', $payload);
        $response->assertStatus(201);
        $stockId = $response->json('data.id');

        // Kasir cannot update
        $response = $this->actingAs($this->kasir, 'sanctum')->putJson("/api/stock/{$stockId}", [
            'name' => 'Pewangi Sakura Updated',
            'unit' => 'liter',
            'min_stock' => 5,
        ]);
        $response->assertStatus(403);

        // Admin can update
        $response = $this->actingAs($this->admin, 'sanctum')->putJson("/api/stock/{$stockId}", [
            'name' => 'Pewangi Sakura Updated',
            'unit' => 'liter',
            'min_stock' => 5,
        ]);
        $response->assertStatus(200);
        $this->assertDatabaseHas('stock_items', ['name' => 'Pewangi Sakura Updated', 'min_stock' => 5]);
    }

    /**
     * Test stock adjustment.
     */
    public function test_stock_adjustment(): void
    {
        $item = StockItem::create([
            'name' => 'Detergen',
            'unit' => 'liter',
            'stock' => 10,
            'min_stock' => 2,
        ]);

        // Kasir cannot adjust
        $response = $this->actingAs($this->kasir, 'sanctum')
            ->postJson("/api/stock/{$item->id}/adjust", [
                'quantity' => 5,
                'type' => 'in',
            ]);
        $response->assertStatus(403);

        // Admin can adjust in
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/stock/{$item->id}/adjust", [
                'quantity' => 5,
                'type' => 'in',
                'description' => 'Tambah stok bulanan',
            ]);
        $response->assertStatus(200)
            ->assertJsonPath('data.stock', 15);

        $this->assertDatabaseHas('stock_movements', [
            'stock_item_id' => $item->id,
            'type' => 'in',
            'quantity' => 5,
            'description' => 'Tambah stok bulanan',
        ]);

        // Admin can adjust out
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/stock/{$item->id}/adjust", [
                'quantity' => 3,
                'type' => 'out',
                'description' => 'Pakai untuk laundry',
            ]);
        $response->assertStatus(200)
            ->assertJsonPath('data.stock', 12);

        $this->assertDatabaseHas('stock_movements', [
            'stock_item_id' => $item->id,
            'type' => 'out',
            'quantity' => 3,
            'description' => 'Pakai untuk laundry',
        ]);

        // Out exceeding stock should fail
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/stock/{$item->id}/adjust", [
                'quantity' => 50,
                'type' => 'out',
                'description' => 'Pakai kebanyakan',
            ]);
        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * Test stock low list.
     */
    public function test_stock_low_list(): void
    {
        StockItem::create(['name' => 'Detergen Aman', 'unit' => 'liter', 'stock' => 10, 'min_stock' => 2]);
        StockItem::create(['name' => 'Pewangi Habis', 'unit' => 'liter', 'stock' => 1, 'min_stock' => 5]);

        $response = $this->actingAs($this->kasir, 'sanctum')->getJson('/api/stock/low');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Pewangi Habis');
    }

    /**
     * Test settings index and update.
     */
    public function test_settings_flow(): void
    {
        Setting::create(['key' => 'laundry_name', 'value' => 'Laundry A']);
        Setting::create(['key' => 'laundry_address', 'value' => 'Alamat A']);
        Setting::create(['key' => 'laundry_phone', 'value' => '123456']);
        Setting::create(['key' => 'notification_template', 'value' => 'Template A']);

        // Anyone can view settings
        $response = $this->getJson('/api/settings');
        $response->assertStatus(200)
            ->assertJsonPath('data.laundry_name', 'Laundry A');

        $payload = [
            'laundry_name' => 'Laundry B',
            'laundry_address' => 'Alamat B',
            'laundry_phone' => '654321',
            'notification_template' => 'Template B',
        ];

        // Kasir cannot update
        $response = $this->actingAs($this->kasir, 'sanctum')->putJson('/api/settings', $payload);
        $response->assertStatus(403);

        // Admin can update
        $response = $this->actingAs($this->admin, 'sanctum')->putJson('/api/settings', $payload);
        $response->assertStatus(200)
            ->assertJsonPath('data.laundry_name', 'Laundry B')
            ->assertJsonPath('data.laundry_address', 'Alamat B');
    }
}
