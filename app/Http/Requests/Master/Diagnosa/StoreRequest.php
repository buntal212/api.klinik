<?php

namespace App\Http\Requests\Master\Diagnosa;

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
            'kode' => ['required', 'string', 'max:10', 'unique:diagnosa,kode'],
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
            'kode.required' => 'Kode diagnosa wajib diisi.',
            'kode.max' => 'Kode diagnosa maksimal 10 karakter.',
            'kode.unique' => 'Kode diagnosa sudah digunakan.',
            'nama_en.required' => 'Nama diagnosa (English) wajib diisi.',
            'nama_en.max' => 'Nama diagnosa (English) maksimal 255 karakter.',
            'nama_id.required' => 'Nama diagnosa (Indonesia) wajib diisi.',
            'nama_id.max' => 'Nama diagnosa (Indonesia) maksimal 255 karakter.',
            'kategori.required' => 'Kategori diagnosa wajib diisi.',
            'kategori.max' => 'Kategori diagnosa maksimal 150 karakter.',
        ];
    }
}
