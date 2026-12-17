<?php

namespace App\Http\Requests\Master\Obat;

use App\Models\Master\Obat;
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
            'kode_kfa' => ['sometimes', 'string', 'max:30'],
            'nama_obat' => ['sometimes', 'string', 'max:255'],
            'jenis' => ['sometimes', 'string', 'in:'.implode(',', Obat::JENIS_OPTIONS)],
            'bentuk_sediaan' => ['sometimes', 'nullable', 'string', 'max:100'],
            'kekuatan' => ['sometimes', 'nullable', 'string', 'max:100'],
            'satuan' => ['sometimes', 'nullable', 'string', 'max:50'],
            'harga' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kode_kfa.max' => 'Kode KFA maksimal 30 karakter.',
            'nama_obat.max' => 'Nama obat maksimal 255 karakter.',
            'jenis.in' => 'Jenis obat tidak valid. Pilihan: '.implode(', ', Obat::JENIS_OPTIONS),
            'bentuk_sediaan.max' => 'Bentuk sediaan maksimal 100 karakter.',
            'kekuatan.max' => 'Kekuatan maksimal 100 karakter.',
            'satuan.max' => 'Satuan maksimal 50 karakter.',
            'harga.numeric' => 'Harga harus berupa angka.',
            'harga.min' => 'Harga tidak boleh negatif.',
        ];
    }
}
