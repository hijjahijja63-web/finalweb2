<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $totalPaid = $this->payments ? $this->payments->sum('amount_paid') : 0;
        $remaining = (float) $this->total_price - $totalPaid;
        
        $paymentStatus = 'belum_bayar';
        if ($totalPaid >= (float) $this->total_price && (float) $this->total_price > 0) {
            $paymentStatus = 'lunas';
        } elseif ($totalPaid > 0) {
            $paymentStatus = 'dp';
        }

        return [
            'id' => $this->id,
            'invoice_code' => $this->invoice_code,
            'customer' => $this->customer ? new UserResource($this->customer) : null,
            'cashier' => $this->cashier ? new UserResource($this->cashier) : null,
            'status' => $this->status,
            'total_price' => (float) $this->total_price,
            'notes' => $this->notes,
            'finished_at' => $this->finished_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'payment_summary' => [
                'status' => $paymentStatus,
                'amount_paid' => (float) $totalPaid,
                'remaining_balance' => (float) max(0, $remaining),
            ]
        ];
    }
}
