<?php

namespace App\Http\Requests\Master\Tindakan;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'kode' => ['sometimes', 'string', 'max:10'],
            'nama_en' => ['sometimes', 'string', 'max:255'],
            'nama_id' => ['sometimes', 'string', 'max:255'],
            'kategori' => ['sometimes', 'string', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kode.max' => 'Kode tindakan maksimal 10 karakter.',
            'nama_en.max' => 'Nama tindakan (English) maksimal 255 karakter.',
            'nama_id.max' => 'Nama tindakan (Indonesia) maksimal 255 karakter.',
            'kategori.max' => 'Kategori tindakan maksimal 150 karakter.',
        ];
    }
}
