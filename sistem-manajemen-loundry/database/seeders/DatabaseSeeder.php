<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seeding Admin
        User::factory()->create([
            'name' => 'Admin Laundry',
            'email' => 'admin@laundry.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        // Seeding Kasir
        User::factory()->create([
            'name' => 'Kasir Laundry',
            'email' => 'kasir@laundry.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
        ]);

        // Seeding Pelanggan
        User::factory()->create([
            'name' => 'Pelanggan Laundry',
            'email' => 'pelanggan@laundry.com',
            'role' => 'pelanggan',
            'password' => bcrypt('password'),
        ]);

        User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@laundry.com',
            'role' => 'pelanggan',
        ]);

        User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@laundry.com',
            'role' => 'pelanggan',
        ]);

        User::factory()->create([
            'name' => 'Joko Widodo',
            'email' => 'joko@laundry.com',
            'role' => 'pelanggan',
        ]);

        // Seeding Services (Fase 2)
        \App\Models\Service::create([
            'name' => 'Cuci Komplit (Cuci + Setrika)',
            'unit' => 'kg',
            'price' => 8000,
            'duration_hours' => 24,
        ]);
        \App\Models\Service::create([
            'name' => 'Cuci Kering',
            'unit' => 'kg',
            'price' => 6000,
            'duration_hours' => 12,
        ]);
        \App\Models\Service::create([
            'name' => 'Setrika Saja',
            'unit' => 'kg',
            'price' => 5000,
            'duration_hours' => 12,
        ]);
        \App\Models\Service::create([
            'name' => 'Cuci Bed Cover',
            'unit' => 'item',
            'price' => 25000,
            'duration_hours' => 48,
        ]);
        \App\Models\Service::create([
            'name' => 'Cuci Selimut',
            'unit' => 'item',
            'price' => 15000,
            'duration_hours' => 24,
        ]);

        // Seeding Stock Items (Fase 2)
        $detergen = \App\Models\StockItem::create([
            'name' => 'Detergen Cair',
            'unit' => 'liter',
            'stock' => 50.00,
            'min_stock' => 10.00,
        ]);
        $pewangi = \App\Models\StockItem::create([
            'name' => 'Pewangi Pakaian',
            'unit' => 'liter',
            'stock' => 30.00,
            'min_stock' => 5.00,
        ]);
        $plastik = \App\Models\StockItem::create([
            'name' => 'Plastik Packing 5kg',
            'unit' => 'pcs',
            'stock' => 8.00, // Menipis untuk test alert
            'min_stock' => 10.00,
        ]);
        $hanger = \App\Models\StockItem::create([
            'name' => 'Hanger Pakaian',
            'unit' => 'pcs',
            'stock' => 100.00,
            'min_stock' => 20.00,
        ]);
        $label = \App\Models\StockItem::create([
            'name' => 'Label Kertas',
            'unit' => 'pcs',
            'stock' => 4.00, // Menipis untuk test alert
            'min_stock' => 50.00,
        ]);

        // Seeding Stock Movements (Fase 2)
        \App\Models\StockMovement::create([
            'stock_item_id' => $detergen->id,
            'type' => 'in',
            'quantity' => 50.00,
            'description' => 'Stok awal barang',
        ]);
        \App\Models\StockMovement::create([
            'stock_item_id' => $pewangi->id,
            'type' => 'in',
            'quantity' => 30.00,
            'description' => 'Stok awal barang',
        ]);
        \App\Models\StockMovement::create([
            'stock_item_id' => $plastik->id,
            'type' => 'in',
            'quantity' => 10.00,
            'description' => 'Stok awal barang',
        ]);
        \App\Models\StockMovement::create([
            'stock_item_id' => $plastik->id,
            'type' => 'out',
            'quantity' => 2.00,
            'description' => 'Digunakan untuk packing order INV-001',
        ]);
        \App\Models\StockMovement::create([
            'stock_item_id' => $hanger->id,
            'type' => 'in',
            'quantity' => 100.00,
            'description' => 'Stok awal barang',
        ]);
        \App\Models\StockMovement::create([
            'stock_item_id' => $label->id,
            'type' => 'in',
            'quantity' => 4.00,
            'description' => 'Stok awal barang',
        ]);

        // Seeding Settings (Fase 2)
        \App\Models\Setting::create([
            'key' => 'laundry_name',
            'value' => 'Antigravity Premium Laundry',
        ]);
        \App\Models\Setting::create([
            'key' => 'laundry_address',
            'value' => 'Jl. Pahlawan No. 45, Kota Bandung',
        ]);
        \App\Models\Setting::create([
            'key' => 'laundry_phone',
            'value' => '081234567890',
        ]);
        \App\Models\Setting::create([
            'key' => 'notification_template',
            'value' => 'Halo {name}, orderan Anda {invoice} statusnya saat ini: {status}. Terima kasih telah mempercayai kami!',
        ]);

        // Query users & services for seeding orders (Fase 3)
        $customers = User::where('role', 'pelanggan')->get();
        $cashierUser = User::where('role', 'kasir')->first();
        $services = \App\Models\Service::all();

        // 15 orders data
        $ordersData = [
            ['status' => 'diterima', 'days_ago' => 0, 'items' => [[0, 3.5], [1, 1]]],
            ['status' => 'diterima', 'days_ago' => 0, 'items' => [[2, 2.0]]],
            ['status' => 'diterima', 'days_ago' => 1, 'items' => [[3, 1]]],
            ['status' => 'diproses', 'days_ago' => 1, 'items' => [[0, 5.0]], 'payment' => 'dp', 'amount' => 20000],
            ['status' => 'diproses', 'days_ago' => 2, 'items' => [[1, 4.0], [2, 1]]],
            ['status' => 'diproses', 'days_ago' => 2, 'items' => [[4, 2]]],
            ['status' => 'selesai', 'days_ago' => 3, 'items' => [[0, 2.5]], 'payment' => 'lunas', 'finished_offset' => 2],
            ['status' => 'selesai', 'days_ago' => 4, 'items' => [[3, 2]], 'payment' => 'lunas', 'finished_offset' => 3],
            // For testing reminder (status selesai but not diambil, created 5 days ago, finished 4 days ago)
            ['status' => 'selesai', 'days_ago' => 5, 'items' => [[1, 3.0]], 'payment' => 'lunas', 'finished_offset' => 4],
            ['status' => 'selesai', 'days_ago' => 6, 'items' => [[2, 1.5], [3, 1]], 'payment' => 'dp', 'amount' => 10000, 'finished_offset' => 5],
            ['status' => 'diambil', 'days_ago' => 7, 'items' => [[0, 4.0]], 'payment' => 'lunas', 'finished_offset' => 6],
            ['status' => 'diambil', 'days_ago' => 8, 'items' => [[1, 2.0]], 'payment' => 'lunas', 'finished_offset' => 7],
            ['status' => 'diambil', 'days_ago' => 10, 'items' => [[3, 1]], 'payment' => 'lunas', 'finished_offset' => 9],
            ['status' => 'dibatalkan', 'days_ago' => 1, 'items' => [[0, 2.0]]],
            ['status' => 'dibatalkan', 'days_ago' => 3, 'items' => [[2, 3.0]]],
        ];

        foreach ($ordersData as $index => $oData) {
            $createdDate = now()->subDays($oData['days_ago']);
            $invoiceCode = "INV-" . $createdDate->format('Ymd') . "-" . str_pad($index + 1, 4, '0', STR_PAD_LEFT);
            $customer = $customers->get($index % $customers->count());

            // Calculate total price
            $totalPrice = 0.00;
            $itemsToCreate = [];
            foreach ($oData['items'] as $itemIndexQty) {
                $service = $services->get($itemIndexQty[0]);
                $qty = $itemIndexQty[1];
                $subtotal = (float) $service->price * $qty;
                $totalPrice += $subtotal;
                $itemsToCreate[] = [
                    'service_id' => $service->id,
                    'quantity' => $qty,
                    'price' => $service->price,
                    'subtotal' => $subtotal,
                ];
            }

            $finishedAt = null;
            if (isset($oData['finished_offset'])) {
                $finishedAt = now()->subDays($oData['finished_offset']);
            }

            $order = \App\Models\Order::create([
                'invoice_code' => $invoiceCode,
                'customer_id' => $customer->id,
                'cashier_id' => $cashierUser->id,
                'status' => $oData['status'],
                'total_price' => $totalPrice,
                'notes' => 'Catatan order #' . ($index + 1),
                'finished_at' => $finishedAt,
                'created_at' => $createdDate,
                'updated_at' => $createdDate,
            ]);

            foreach ($itemsToCreate as $itemData) {
                \App\Models\OrderItem::create(array_merge($itemData, [
                    'order_id' => $order->id,
                    'created_at' => $createdDate,
                    'updated_at' => $createdDate,
                ]));
            }

            if (isset($oData['payment'])) {
                $amountPaid = $oData['payment'] === 'lunas' ? $totalPrice : $oData['amount'];
                $remaining = $totalPrice - $amountPaid;
                
                \App\Models\Payment::create([
                    'order_id' => $order->id,
                    'payment_method' => $index % 2 === 0 ? 'tunai' : 'qris',
                    'payment_status' => $oData['payment'] === 'lunas' ? 'lunas' : 'dp',
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => max(0, $remaining),
                    'created_at' => $createdDate,
                    'updated_at' => $createdDate,
                ]);
            }
        }
    }
}
