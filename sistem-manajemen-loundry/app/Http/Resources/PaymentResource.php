<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'invoice_code' => $this->order?->invoice_code,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'amount_paid' => (float) $this->amount_paid,
            'remaining_balance' => (float) $this->remaining_balance,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
