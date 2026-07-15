<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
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
            'laundry_name' => ['required', 'string', 'max:255'],
            'laundry_address' => ['required', 'string'],
            'laundry_phone' => ['required', 'string', 'max:20'],
            'notification_template' => ['required', 'string'],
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
            'laundry_name.required' => 'Nama laundry wajib diisi.',
            'laundry_address.required' => 'Alamat laundry wajib diisi.',
            'laundry_phone.required' => 'No HP laundry wajib diisi.',
            'notification_template.required' => 'Template notifikasi wajib diisi.',
        ];
    }
}
