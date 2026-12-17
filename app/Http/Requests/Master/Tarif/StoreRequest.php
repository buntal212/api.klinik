<?php

namespace App\Http\Requests\Master\Tarif;

use App\Models\Master\Tarif;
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
            'kode_tarif' => ['required', 'string', 'max:20', 'unique:tarif,kode_tarif'],
            'nama_tarif' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'string', 'in:'.implode(',', Tarif::JENIS_OPTIONS)],
            'tindakan_id' => ['sometimes', 'nullable', 'exists:tindakan,id'],
            'harga' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kode_tarif.required' => 'Kode tarif wajib diisi.',
            'kode_tarif.max' => 'Kode tarif maksimal 20 karakter.',
            'kode_tarif.unique' => 'Kode tarif sudah digunakan.',
            'nama_tarif.required' => 'Nama tarif wajib diisi.',
            'nama_tarif.max' => 'Nama tarif maksimal 150 karakter.',
            'jenis.required' => 'Jenis tarif wajib diisi.',
            'jenis.in' => 'Jenis tarif tidak valid. Pilihan: '.implode(', ', Tarif::JENIS_OPTIONS),
            'tindakan_id.exists' => 'Tindakan tidak ditemukan.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.numeric' => 'Harga harus berupa angka.',
            'harga.min' => 'Harga tidak boleh negatif.',
        ];
    }
}
