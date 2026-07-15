<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * Record a new payment.
     *
     * @param array $data
     * @return Payment
     */
    public function inputPayment(array $data): Payment
    {
        return DB::transaction(function () use ($data) {
            $order = Order::lockForUpdate()->findOrFail($data['order_id']);

            $totalPaidBefore = $order->payments()->sum('amount_paid');
            $currentPayment = (float) $data['amount_paid'];
            $totalPaidAfter = $totalPaidBefore + $currentPayment;
            
            $remaining = (float) $order->total_price - $totalPaidAfter;
            if ($remaining < 0) {
                $remaining = 0.00;
            }

            $paymentStatus = 'belum_bayar';
            if ($totalPaidAfter >= (float) $order->total_price) {
                $paymentStatus = 'lunas';
            } elseif ($totalPaidAfter > 0) {
                $paymentStatus = 'dp';
            }

            // Create payment log
            $payment = Payment::create([
                'order_id' => $order->id,
                'payment_method' => $data['payment_method'],
                'payment_status' => $paymentStatus,
                'amount_paid' => $currentPayment,
                'remaining_balance' => $remaining,
            ]);

            return $payment;
        });
    }
}
