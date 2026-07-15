<?php

namespace Tests\Feature;

use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class NotificationTrackingTest extends TestCase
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

        // Create default settings
        Setting::create(['key' => 'laundry_name', 'value' => 'Antigravity Laundry']);
        Setting::create(['key' => 'laundry_address', 'value' => 'Jl. Pahlawan']);
        Setting::create(['key' => 'laundry_phone', 'value' => '08123']);
        Setting::create(['key' => 'notification_template', 'value' => 'Halo {name}, orderan {invoice} statusnya: {status}.']);
    }

    /**
     * Test order status update triggers event and logs notification.
     */
    public function test_order_status_update_triggers_event_and_logs(): void
    {
        Event::fake([OrderStatusChanged::class]);

        $order = Order::create([
            'invoice_code' => 'INV-20260705-0001',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'status' => 'diterima',
            'total_price' => 10000,
        ]);

        // Trigger update status
        $this->actingAs($this->kasir, 'sanctum')
            ->patchJson("/api/orders/{$order->id}/status", ['status' => 'diproses']);

        Event::assertDispatched(OrderStatusChanged::class, function ($event) use ($order) {
            return $event->order->id === $order->id && $event->order->status === 'diproses';
        });
    }

    public function test_listener_sends_notification_with_replaced_template(): void
    {
        Log::shouldReceive('info')
            ->once()
            ->with(\Mockery::on(function ($message) {
                return str_contains($message, 'NOTIFIKASI DIKIRIM') 
                    && str_contains($message, $this->pelanggan->name)
                    && str_contains($message, 'INV-20260705-0001')
                    && str_contains($message, 'diproses');
            }));
        Log::shouldReceive('info')->zeroOrMoreTimes();

        $order = Order::create([
            'invoice_code' => 'INV-20260705-0001',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'status' => 'diterima',
            'total_price' => 10000,
        ]);

        // Act - this will trigger the real listener
        $this->actingAs($this->kasir, 'sanctum')
            ->patchJson("/api/orders/{$order->id}/status", ['status' => 'diproses']);
    }

    /**
     * Test QR Code generation.
     */
    public function test_qr_code_generation(): void
    {
        $order = Order::create([
            'invoice_code' => 'INV-20260705-0001',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'total_price' => 10000,
        ]);

        $response = $this->actingAs($this->pelanggan, 'sanctum')
            ->getJson("/api/orders/{$order->id}/qrcode");

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'image/svg+xml');
        
        $this->assertStringContainsString('<svg', $response->getContent());
    }

    /**
     * Test pickup reminder command sends notification only to old finished orders.
     */
    public function test_pickup_reminder_command(): void
    {
        // 1. Order selesai 4 hari yang lalu (harusnya di-reminder)
        $orderOld = Order::create([
            'invoice_code' => 'INV-OLD-0001',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'status' => 'selesai',
            'total_price' => 10000,
            'finished_at' => now()->subDays(4),
        ]);

        // 2. Order selesai baru saja (tidak di-reminder)
        $orderNew = Order::create([
            'invoice_code' => 'INV-NEW-0002',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'status' => 'selesai',
            'total_price' => 10000,
            'finished_at' => now()->subHours(5),
        ]);

        // 3. Order diproses 4 hari yang lalu (tidak di-reminder karena status bukan selesai)
        $orderProcess = Order::create([
            'invoice_code' => 'INV-PROC-0003',
            'customer_id' => $this->pelanggan->id,
            'cashier_id' => $this->kasir->id,
            'status' => 'diproses',
            'total_price' => 10000,
            'finished_at' => now()->subDays(4),
        ]);

        // Expectation: Logger receives 1 log for the old order, but none for the new/processing ones
        Log::shouldReceive('info')
            ->once()
            ->with(\Mockery::on(function ($message) {
                return str_contains($message, 'INV-OLD-0001') && str_contains($message, 'belum diambil');
            }));
        Log::shouldReceive('info')->zeroOrMoreTimes();

        // Run the command
        $this->artisan('laundry:send-pickup-reminder')
            ->expectsOutput('Memulai pencarian order yang belum diambil > 3 hari...')
            ->expectsOutput('Reminder dikirim untuk order: INV-OLD-0001 ke pelanggan: ' . $this->pelanggan->name)
            ->expectsOutput('Selesai. Total reminder dikirim: 1')
            ->assertExitCode(0);
    }
}
