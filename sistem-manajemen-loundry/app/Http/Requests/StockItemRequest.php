<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockItemRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:50'],
            'stock' => ['nullable', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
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
            'name.required' => 'Nama bahan wajib diisi.',
            'unit.required' => 'Satuan wajib diisi (misal: liter, kg, pcs).',
            'stock.numeric' => 'Stok harus berupa angka.',
            'stock.min' => 'Stok minimal 0.',
            'min_stock.required' => 'Batas minimum stok wajib diisi.',
            'min_stock.numeric' => 'Batas minimum stok harus berupa angka.',
            'min_stock.min' => 'Batas minimum stok minimal 0.',
        ];
    }
}
