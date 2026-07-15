<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderRequest extends FormRequest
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
            'customer_id' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'exists:services,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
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
            'customer_id.exists' => 'Pelanggan tidak ditemukan.',
            'items.required' => 'Item layanan wajib diisi.',
            'items.array' => 'Item layanan harus berupa array.',
            'items.min' => 'Order minimal harus memiliki 1 item layanan.',
            'items.*.service_id.required' => 'Layanan wajib diisi.',
            'items.*.service_id.exists' => 'Layanan tidak ditemukan.',
            'items.*.quantity.required' => 'Jumlah/berat item wajib diisi.',
            'items.*.quantity.numeric' => 'Jumlah/berat item harus berupa angka.',
            'items.*.quantity.gt' => 'Jumlah/berat item harus lebih besar dari 0.',
        ];
    }
}
