<?php

namespace App\Http\Requests\Pelayanan;

use Illuminate\Foundation\Http\FormRequest;

class SaveSoapFisikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subjective' => ['nullable', 'string'],
            'objective' => ['nullable', 'string'],
            'assessment' => ['nullable', 'string'],
            'plan' => ['nullable', 'string'],
            'prognosa' => ['nullable', 'string', 'max:50'],
            'pemeriksaan_fisik' => ['nullable', 'array'],
            'pemeriksaan_fisik.kepala_leher' => ['nullable', 'string'],
            'pemeriksaan_fisik.thorax' => ['nullable', 'string'],
            'pemeriksaan_fisik.abdomen' => ['nullable', 'string'],
            'pemeriksaan_fisik.ekstremitas' => ['nullable', 'string'],
            'pemeriksaan_fisik.status_lokalis' => ['nullable', 'string'],
            'pemeriksaan_fisik.catatan' => ['nullable', 'string'],
        ];
    }
}
