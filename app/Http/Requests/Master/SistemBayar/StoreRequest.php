<?php

namespace App\Http\Requests\Master\SistemBayar;

use App\Models\Master\SistemBayar;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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

        foreach (['nama_sistem_bayar', 'jenis'] as $requiredStringField) {
            if ($this->has($requiredStringField) && is_string($this->input($requiredStringField))) {
                $merge[$requiredStringField] = trim($this->input($requiredStringField));
            }
        }

        foreach (['kode_bpjs', 'deskripsi'] as $nullableStringField) {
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
            'nama_sistem_bayar' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'string', 'max:30', Rule::in(SistemBayar::JENIS_OPTIONS)],
            'kode_bpjs' => ['nullable', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nama_sistem_bayar.required' => 'Nama sistem bayar wajib diisi.',
            'nama_sistem_bayar.max' => 'Nama sistem bayar maksimal 100 karakter.',
            'jenis.required' => 'Jenis sistem bayar wajib dipilih.',
            'jenis.in' => 'Jenis sistem bayar tidak valid.',
            'kode_bpjs.max' => 'Kode BPJS maksimal 20 karakter.',
            'is_active.boolean' => 'Status aktif harus berupa nilai boolean.',
        ];
    }
}
