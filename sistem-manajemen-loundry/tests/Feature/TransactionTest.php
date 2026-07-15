<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $kasir;
    protected User $pelanggan;
    protected User $otherPelanggan;
    protected Service $serviceKg;
    protected Service $serviceItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->kasir = User::factory()->create(['role' => 'kasir']);
        $this->pelanggan = User::factory()->create(['role' => 'pelanggan']);
        $this->otherPelanggan = User::factory()->create(['role' => 'pelanggan']);

        $this->serviceKg = Service::create([
            'name' => 'Cuci Komplit',
            'unit' => 'kg',
            'price' => 8000.00,
            'duration_hours' => 24,
        ]);

        $this->serviceItem = Service::create([
            'name' => 'Bed Cover',
            'unit' => 'item',
            'price' => 25000.00,
            'duration_hours' => 48,
        ]);
    }

    /**
     * Test admin/kasir can create order.
     */
    public function test_admin_and_kasir_can_create_order(): void
    {
        $payload = [
            'customer_id' => $this->pelanggan->id,
            'notes' => 'Tolong dicuci bersih',
            'items' => [
                [
                    'service_id' => $this->serviceKg->id,
                    'quantity' => 2.5
                ],
                [
                    'service_id' => $this->serviceItem->id,
                    'quantity' => 1
                ]
            ]
        ];

        // Total should be: (8000 * 2.5) + (25000 * 1) = 20000 + 25000 = 45000

        $response = $this->actingAs($this->kasir, 'sanctum')
            ->postJson('/api/orders', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.total_price', 45000)
            ->assertJsonPath('data.notes', 'Tolong dicuci bersih');

        $invoice = $response->json('data.invoice_code');
        $this->assertStringStartsWith('INV-' . now()->format('Ymd') . '-', $invoice);

        $this->assertDatabaseHas('orders', [
            'invoice_code' => $invoice,
            'total_price' => 45000,
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
        ]);

        $this->assertDatabaseHas('order_items', [
            'quantity' => 2.5,
            'price' => 8000,
        ]);
    }

    /**
     * Test pelanggan cannot create order.
     */
    public function test_pelanggan_cannot_create_order(): void
    {
        $response = $this->actingAs($this->pelanggan, 'sanctum')
            ->postJson('/api/orders', [
                'customer_id' => $this->pelanggan->id,
                'items' => [
                    ['service_id' => $this->serviceKg->id, 'quantity' => 2]
                ]
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test list orders filtering and role access.
     */
    public function test_list_orders_filtering_and_role_access(): void
    {
        // Create an order for $this->pelanggan
        $order1 = Order::create([
            'invoice_code' => 'INV-20260705-0001',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'total_price' => 10000,
            'status' => 'diterima',
        ]);

        // Create an order for otherPelanggan
        $order2 = Order::create([
            'invoice_code' => 'INV-20260705-0002',
            'customer_id' => $this->otherPelanggan->id,
            'cashier_id' => $this->kasir->id,
            'total_price' => 20000,
            'status' => 'diproses',
        ]);

        // Admin can see both
        $response = $this->actingAs($this->admin, 'sanctum')->getJson('/api/orders');
        $response->assertStatus(200)->assertJsonCount(2, 'data');

        // Filter by status for admin
        $response = $this->actingAs($this->admin, 'sanctum')->getJson('/api/orders?status=diproses');
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.invoice_code', 'INV-20260705-0002');

        // Pelanggan can only see order1
        $response = $this->actingAs($this->pelanggan, 'sanctum')->getJson('/api/orders');
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.invoice_code', 'INV-20260705-0001');
    }

    /**
     * Test show order details & isolation.
     */
    public function test_show_order_details_and_isolation(): void
    {
        $order = Order::create([
            'invoice_code' => 'INV-20260705-0001',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'total_price' => 10000,
        ]);

        // Pelanggan can see own order
        $response = $this->actingAs($this->pelanggan, 'sanctum')->getJson("/api/orders/{$order->id}");
        $response->assertStatus(200);

        // otherPelanggan cannot see order
        $response = $this->actingAs($this->otherPelanggan, 'sanctum')->getJson("/api/orders/{$order->id}");
        $response->assertStatus(403);
    }

    /**
     * Test status updating and finished_at logging.
     */
    public function test_status_updating(): void
    {
        $order = Order::create([
            'invoice_code' => 'INV-20260705-0001',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'total_price' => 10000,
            'status' => 'diterima',
        ]);

        // Pelanggan cannot update status
        $response = $this->actingAs($this->pelanggan, 'sanctum')
            ->patchJson("/api/orders/{$order->id}/status", ['status' => 'diproses']);
        $response->assertStatus(403);

        // Kasir can update status to 'diproses'
        $response = $this->actingAs($this->kasir, 'sanctum')
            ->patchJson("/api/orders/{$order->id}/status", ['status' => 'diproses']);
        $response->assertStatus(200)->assertJsonPath('data.status', 'diproses');

        // Admin can update status to 'selesai' and logs finished_at
        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/orders/{$order->id}/status", ['status' => 'selesai']);
        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'selesai');
        
        $this->assertNotNull($response->json('data.finished_at'));
    }

    /**
     * Test payment flow (DP & Lunas).
     */
    public function test_payment_flow_dp_and_lunas(): void
    {
        $order = Order::create([
            'invoice_code' => 'INV-20260705-0001',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'total_price' => 50000,
            'status' => 'diterima',
        ]);

        // Pelanggan cannot post payment
        $response = $this->actingAs($this->pelanggan, 'sanctum')->postJson('/api/payments', [
            'order_id' => $order->id,
            'payment_method' => 'tunai',
            'amount_paid' => 20000,
        ]);
        $response->assertStatus(403);

        // Kasir posts DP payment (20,000 / 50,000)
        $response = $this->actingAs($this->kasir, 'sanctum')->postJson('/api/payments', [
            'order_id' => $order->id,
            'payment_method' => 'tunai',
            'amount_paid' => 20000,
        ]);
        $response->assertStatus(201)
            ->assertJsonPath('data.payment_status', 'dp')
            ->assertJsonPath('data.remaining_balance', 30000);

        // Kasir posts final payment (30,000 / 30,000 remaining)
        $response = $this->actingAs($this->kasir, 'sanctum')->postJson('/api/payments', [
            'order_id' => $order->id,
            'payment_method' => 'qris',
            'amount_paid' => 30000,
        ]);
        $response->assertStatus(201)
            ->assertJsonPath('data.payment_status', 'lunas')
            ->assertJsonPath('data.remaining_balance', 0);

        // Check history of payments
        $response = $this->actingAs($this->pelanggan, 'sanctum')->getJson("/api/payments/history/{$order->id}");
        $response->assertStatus(200)->assertJsonCount(2, 'data');
    }
}
