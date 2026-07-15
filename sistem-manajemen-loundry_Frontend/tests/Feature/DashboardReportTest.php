<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $kasir;
    protected User $pelanggan;
    protected Service $serviceKg;
    protected Service $serviceItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->kasir = User::factory()->create(['role' => 'kasir']);
        $this->pelanggan = User::factory()->create(['role' => 'pelanggan']);

        $this->serviceKg = Service::create([
            'name' => 'Cuci Kiloan',
            'unit' => 'kg',
            'price' => 8000.00,
            'duration_hours' => 24,
        ]);

        $this->serviceItem = Service::create([
            'name' => 'Setrika Satuan',
            'unit' => 'item',
            'price' => 5000.00,
            'duration_hours' => 24,
        ]);
    }

    /**
     * Test dashboard summary statistics.
     */
    public function test_dashboard_summary_for_admin_and_kasir(): void
    {
        // Create orders today
        $order1 = Order::create([
            'invoice_code' => 'INV-TODAY-01',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'status' => 'diterima',
            'total_price' => 20000,
        ]);

        $order2 = Order::create([
            'invoice_code' => 'INV-TODAY-02',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'status' => 'selesai',
            'total_price' => 15000,
        ]);

        // Create payments today
        Payment::create([
            'order_id' => $order1->id,
            'payment_method' => 'tunai',
            'payment_status' => 'dp',
            'amount_paid' => 10000,
            'remaining_balance' => 10000,
        ]);

        Payment::create([
            'order_id' => $order2->id,
            'payment_method' => 'qris',
            'payment_status' => 'lunas',
            'amount_paid' => 15000,
            'remaining_balance' => 0,
        ]);

        // Hit summary endpoint as kasir
        $response = $this->actingAs($this->kasir, 'sanctum')
            ->getJson('/api/dashboard/summary');

        $response->assertStatus(200)
            ->assertJsonPath('data.total_orders_today', 2)
            ->assertJsonPath('data.revenue_today', 25000) // 10000 + 15000
            ->assertJsonPath('data.pending_orders', 2); // both are diterima and selesai (not diambil yet)

        // Pelanggan should be blocked
        $response = $this->actingAs($this->pelanggan, 'sanctum')
            ->getJson('/api/dashboard/summary');
        $response->assertStatus(403);
    }

    /**
     * Test top services analytics.
     */
    public function test_top_services_analytics(): void
    {
        $order = Order::create([
            'invoice_code' => 'INV-01',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'status' => 'diterima',
            'total_price' => 35000,
        ]);

        // Add 5.0 units of serviceKg
        OrderItem::create([
            'order_id' => $order->id,
            'service_id' => $this->serviceKg->id,
            'quantity' => 5,
            'price' => 8000,
            'subtotal' => 40000,
        ]);

        // Add 2.0 units of serviceItem
        OrderItem::create([
            'order_id' => $order->id,
            'service_id' => $this->serviceItem->id,
            'quantity' => 2,
            'price' => 5000,
            'subtotal' => 10000,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/dashboard/top-services');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            // Cuci Kiloan should be first because it has quantity 5
            ->assertJsonPath('data.0.service_name', 'Cuci Kiloan')
            ->assertJsonPath('data.0.total_quantity', 5)
            // Setrika Satuan should be second
            ->assertJsonPath('data.1.service_name', 'Setrika Satuan')
            ->assertJsonPath('data.1.total_quantity', 2);
    }

    /**
     * Test revenue reports and date range filters.
     */
    public function test_revenue_report_and_filters(): void
    {
        $order = Order::create([
            'invoice_code' => 'INV-01',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'status' => 'diterima',
            'total_price' => 10000,
            'created_at' => now()->subDays(5),
        ]);

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'amount_paid' => 10000,
            'remaining_balance' => 0,
            'created_at' => now()->subDays(5),
        ]);

        // Hit revenue report for the last 7 days
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/reports/revenue?date_from=' . now()->subDays(7)->toDateString() . '&date_to=' . now()->toDateString());

        $response->assertStatus(200)
            ->assertJsonPath('data.summary.total_revenue', 10000)
            ->assertJsonPath('data.summary.total_orders', 1);
    }

    /**
     * Test Excel and PDF exports.
     */
    public function test_excel_and_pdf_exports(): void
    {
        $order = Order::create([
            'invoice_code' => 'INV-01',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'status' => 'diterima',
            'total_price' => 10000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'amount_paid' => 10000,
            'remaining_balance' => 0,
        ]);

        // 1. Export Excel
        $responseExcel = $this->actingAs($this->admin, 'sanctum')
            ->get('/api/reports/revenue/export-excel');
        
        $responseExcel->assertStatus(200)
            ->assertHeader('Content-Disposition', 'attachment; filename=laporan-pendapatan.xlsx');

        // 2. Export PDF
        $responsePdf = $this->actingAs($this->admin, 'sanctum')
            ->get('/api/reports/revenue/export-pdf');

        $responsePdf->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
