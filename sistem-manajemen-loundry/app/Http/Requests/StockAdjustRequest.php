<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockAdjustRequest extends FormRequest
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
            'quantity' => ['required', 'numeric', 'gt:0'],
            'type' => ['required', 'string', 'in:in,out'],
            'description' => ['nullable', 'string', 'max:255'],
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
            'quantity.required' => 'Jumlah penyesuaian stok wajib diisi.',
            'quantity.numeric' => 'Jumlah penyesuaian harus berupa angka.',
            'quantity.gt' => 'Jumlah penyesuaian harus lebih besar dari 0.',
            'type.required' => 'Tipe penyesuaian wajib diisi.',
            'type.in' => 'Tipe penyesuaian harus berupa in atau out.',
            'description.max' => 'Keterangan maksimal 255 karakter.',
        ];
    }
}
