<?php

namespace App\Http\Requests\Pelayanan;

use Illuminate\Foundation\Http\FormRequest;

class SaveAsesmenVitalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'chief_complaint' => ['nullable', 'string'],
            'riwayat_penyakit_sekarang' => ['nullable', 'string'],
            'riwayat_penyakit_dahulu' => ['nullable', 'string'],
            'riwayat_penyakit_keluarga' => ['nullable', 'string'],
            'riwayat_pengobatan' => ['nullable', 'string'],
            'lama_sakit_hari' => ['nullable', 'integer', 'min:0', 'max:36500'],
            'allergies' => ['nullable', 'array'],
            'allergies.*.kategori' => ['required_with:allergies.*', 'string', 'in:medication,food,environment,biologic'],
            'allergies.*.alergen' => ['required_with:allergies.*', 'string', 'max:150'],
            'allergies.*.reaksi' => ['nullable', 'string', 'max:255'],
            'allergies.*.keparahan' => ['nullable', 'string', 'in:mild,moderate,severe'],
            'vital_signs' => ['nullable', 'array'],
            'vital_signs.systolic' => ['nullable', 'numeric', 'min:40', 'max:300'],
            'vital_signs.diastolic' => ['nullable', 'numeric', 'min:20', 'max:200'],
            'vital_signs.heart_rate' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'vital_signs.temperature' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'vital_signs.respiratory_rate' => ['nullable', 'numeric', 'min:5', 'max:80'],
            'vital_signs.spo2' => ['nullable', 'numeric', 'min:50', 'max:100'],
            'vital_signs.weight' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'vital_signs.height' => ['nullable', 'numeric', 'min:30', 'max:250'],
            'kesadaran' => ['nullable', 'string', 'max:30'],
            'kd_sadar_bpjs' => ['nullable', 'string', 'max:10'],
            'lingkar_perut' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'imt' => ['nullable', 'numeric', 'min:5', 'max:100'],
        ];
    }
}
