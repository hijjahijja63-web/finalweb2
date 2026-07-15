<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Create a new order with items.
     *
     * @param array $data
     * @param User $cashier
     * @return Order
     */
    public function createOrder(array $data, User $cashier): Order
    {
        return DB::transaction(function () use ($data, $cashier) {
            // 1. Generate unique invoice code
            $today = now()->format('Ymd');
            $prefix = "INV-{$today}-";
            
            $lastOrder = Order::where('invoice_code', 'like', $prefix . '%')
                ->orderBy('invoice_code', 'desc')
                ->lockForUpdate()
                ->first();
            
            $nextNumber = 1;
            if ($lastOrder) {
                $parts = explode('-', $lastOrder->invoice_code);
                $lastNum = (int) end($parts);
                $nextNumber = $lastNum + 1;
            }
            $invoiceCode = $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            // 2. Create the order shell
            $order = Order::create([
                'invoice_code' => $invoiceCode,
                'customer_id' => $data['customer_id'] ?? null,
                'cashier_id' => $cashier->id,
                'status' => 'diterima',
                'total_price' => 0.00,
                'notes' => $data['notes'] ?? null,
            ]);

            // 3. Process order items and calculate total price
            $totalPrice = 0.00;
            foreach ($data['items'] as $itemData) {
                $service = Service::findOrFail($itemData['service_id']);
                $subtotal = (float) $service->price * (float) $itemData['quantity'];
                $totalPrice += $subtotal;

                OrderItem::create([
                    'order_id' => $order->id,
                    'service_id' => $service->id,
                    'quantity' => $itemData['quantity'],
                    'price' => $service->price,
                    'subtotal' => $subtotal,
                ]);
            }

            // 4. Update the order total price
            $order->update([
                'total_price' => $totalPrice
            ]);

            // Load relationships
            $order->load(['customer', 'cashier', 'items.service', 'payments']);

            // Trigger notification event
            \App\Events\OrderStatusChanged::dispatch($order);

            return $order;
        });
    }

    /**
     * Update order status.
     *
     * @param Order $order
     * @param string $status
     * @return Order
     */
    public function updateStatus(Order $order, string $status): Order
    {
        $oldStatus = $order->status;
        $order->status = $status;

        if ($status === 'selesai' && $oldStatus !== 'selesai') {
            $order->finished_at = now();
        }

        $order->save();
        $order->load(['customer', 'cashier', 'items.service', 'payments']);

        // Trigger notification event
        \App\Events\OrderStatusChanged::dispatch($order);

        return $order;
    }
}
