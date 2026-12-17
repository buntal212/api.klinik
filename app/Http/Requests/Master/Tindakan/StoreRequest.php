<?php

namespace App\Http\Requests\Master\Tindakan;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:10', 'unique:tindakan,kode'],
            'nama_en' => ['required', 'string', 'max:255'],
            'nama_id' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode tindakan wajib diisi.',
            'kode.max' => 'Kode tindakan maksimal 10 karakter.',
            'kode.unique' => 'Kode tindakan sudah digunakan.',
            'nama_en.required' => 'Nama tindakan (English) wajib diisi.',
            'nama_en.max' => 'Nama tindakan (English) maksimal 255 karakter.',
            'nama_id.required' => 'Nama tindakan (Indonesia) wajib diisi.',
            'nama_id.max' => 'Nama tindakan (Indonesia) maksimal 255 karakter.',
            'kategori.required' => 'Kategori tindakan wajib diisi.',
            'kategori.max' => 'Kategori tindakan maksimal 150 karakter.',
        ];
    }
}
