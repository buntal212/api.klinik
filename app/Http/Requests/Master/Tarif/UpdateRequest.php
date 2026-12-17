<?php

namespace App\Http\Requests\Master\Tarif;

use App\Models\Master\Tarif;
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
            'kode_tarif' => ['sometimes', 'string', 'max:20'],
            'nama_tarif' => ['sometimes', 'string', 'max:150'],
            'jenis' => ['sometimes', 'string', 'in:'.implode(',', Tarif::JENIS_OPTIONS)],
            'tindakan_id' => ['sometimes', 'nullable', 'exists:tindakan,id'],
            'harga' => ['sometimes', 'numeric', 'min:0'],
            'keterangan' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kode_tarif.max' => 'Kode tarif maksimal 20 karakter.',
            'nama_tarif.max' => 'Nama tarif maksimal 150 karakter.',
            'jenis.in' => 'Jenis tarif tidak valid. Pilihan: '.implode(', ', Tarif::JENIS_OPTIONS),
            'tindakan_id.exists' => 'Tindakan tidak ditemukan.',
            'harga.numeric' => 'Harga harus berupa angka.',
            'harga.min' => 'Harga tidak boleh negatif.',
        ];
    }
}
