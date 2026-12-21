<?php

namespace App\Http\Requests\Pelayanan;

use Illuminate\Foundation\Http\FormRequest;

class SaveExaminationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vital_signs' => ['nullable', 'array'],
            'vital_signs.systolic' => ['nullable', 'numeric', 'min:40', 'max:300'],
            'vital_signs.diastolic' => ['nullable', 'numeric', 'min:20', 'max:200'],
            'vital_signs.heart_rate' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'vital_signs.temperature' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'vital_signs.respiratory_rate' => ['nullable', 'numeric', 'min:5', 'max:80'],
            'vital_signs.spo2' => ['nullable', 'numeric', 'min:50', 'max:100'],
            'vital_signs.weight' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'vital_signs.height' => ['nullable', 'numeric', 'min:30', 'max:250'],
            'subjective' => ['nullable', 'string'],
            'objective' => ['nullable', 'string'],
            'kesadaran' => ['nullable', 'string', 'max:30'],
            'lingkar_perut' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'allergies' => ['nullable', 'array'],
            'allergies.*' => ['string', 'max:150'],
            'status_pulang_bpjs' => ['nullable', 'string', 'max:30'],
            'assessment' => ['nullable', 'string'],
            'plan' => ['nullable', 'string'],
            'diagnoses' => ['nullable', 'array'],
            'diagnoses.*.diagnosa_id' => ['required', 'integer', 'exists:diagnosa,id'],
            'diagnoses.*.jenis' => ['required', 'in:primer,sekunder'],
            'diagnoses.*.catatan' => ['nullable', 'string', 'max:255'],
            'procedures' => ['nullable', 'array'],
            'procedures.*.tindakan_id' => ['required', 'integer', 'exists:tindakan,id'],
            'procedures.*.tarif_id' => ['nullable', 'integer', 'exists:tarif,id'],
            'procedures.*.jumlah' => ['required', 'integer', 'min:1'],
            'procedures.*.harga' => ['nullable', 'numeric', 'min:0'],
            'procedures.*.catatan' => ['nullable', 'string', 'max:255'],
            'prescriptions' => ['nullable', 'array'],
            'prescriptions.*.obat_id' => ['required', 'integer', 'exists:obat,id'],
            'prescriptions.*.jumlah' => ['required', 'integer', 'min:1'],
            'prescriptions.*.aturan_pakai' => ['required', 'string', 'max:150'],
            'prescriptions.*.catatan' => ['nullable', 'string', 'max:255'],
            'prescriptions.*.harga' => ['nullable', 'numeric', 'min:0'],
            'finish_encounter' => ['nullable', 'boolean'],
        ];
    }
}
