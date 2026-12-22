<?php

namespace App\Http\Requests\Pelayanan;

use Illuminate\Foundation\Http\FormRequest;

class SaveDiagnosaTindakanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'diagnoses' => ['nullable', 'array'],
            'diagnoses.*.diagnosa_id' => ['required', 'integer', 'exists:diagnosa,id'],
            'diagnoses.*.jenis' => ['required', 'in:primer,sekunder'],
            'diagnoses.*.status_kasus' => ['nullable', 'in:baru,lama'],
            'diagnoses.*.catatan' => ['nullable', 'string', 'max:255'],
            'procedures' => ['nullable', 'array'],
            'procedures.*.tindakan_id' => ['required', 'integer', 'exists:tindakan,id'],
            'procedures.*.tarif_id' => ['nullable', 'integer', 'exists:tarif,id'],
            'procedures.*.jumlah' => ['required', 'integer', 'min:1'],
            'procedures.*.harga' => ['nullable', 'numeric', 'min:0'],
            'procedures.*.catatan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
