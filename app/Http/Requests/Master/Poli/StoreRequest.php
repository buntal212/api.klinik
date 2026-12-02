<?php

namespace App\Http\Requests\Master\Poli;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('is_active')) {
            $normalized = filter_var($this->input('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($normalized !== null) {
                $merge['is_active'] = $normalized;
            }
        }

        if ($this->has('nama_poli') && is_string($this->input('nama_poli'))) {
            $merge['nama_poli'] = trim($this->input('nama_poli'));
        }

        foreach (['kode_bpjs', 'kode_satu_sehat', 'deskripsi'] as $nullableStringField) {
            if ($this->has($nullableStringField) && is_string($this->input($nullableStringField))) {
                $trimmed = trim($this->input($nullableStringField));
                $merge[$nullableStringField] = $trimmed === '' ? null : $trimmed;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'nama_poli' => ['required', 'string', 'max:100'],
            'kode_bpjs' => ['nullable', 'string', 'max:20'],
            'kode_satu_sehat' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nama_poli.required' => 'Nama poli wajib diisi.',
            'nama_poli.max' => 'Nama poli maksimal 100 karakter.',
            'kode_bpjs.max' => 'Kode BPJS maksimal 20 karakter.',
            'kode_satu_sehat.max' => 'Kode SATUSEHAT maksimal 100 karakter.',
            'is_active.boolean' => 'Status aktif harus berupa nilai boolean.',
        ];
    }
}
