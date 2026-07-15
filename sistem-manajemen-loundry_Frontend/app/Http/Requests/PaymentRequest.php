<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'order_id' => ['required', 'exists:orders,id'],
            'payment_method' => ['required', 'string', 'in:tunai,transfer,qris'],
            'amount_paid' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'order_id.required' => 'ID order wajib diisi.',
            'order_id.exists' => 'Order tidak ditemukan.',
            'payment_method.required' => 'Metode pembayaran wajib diisi.',
            'payment_method.in' => 'Metode pembayaran harus berupa tunai, transfer, atau qris.',
            'amount_paid.required' => 'Jumlah uang dibayar wajib diisi.',
            'amount_paid.numeric' => 'Jumlah uang dibayar harus berupa angka.',
            'amount_paid.gt' => 'Jumlah uang dibayar harus lebih besar dari 0.',
        ];
    }
}
