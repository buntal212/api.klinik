<?php

namespace App\Http\Requests\Pelayanan;

use Illuminate\Foundation\Http\FormRequest;

class SaveResepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'prescriptions' => ['nullable', 'array'],
            'prescriptions.*.obat_id' => ['required', 'integer', 'exists:obat,id'],
            'prescriptions.*.jenis_resep' => ['nullable', 'in:non_racikan,racikan'],
            'prescriptions.*.dosis' => ['nullable', 'string', 'max:100'],
            'prescriptions.*.frekuensi' => ['nullable', 'string', 'max:100'],
            'prescriptions.*.durasi_hari' => ['nullable', 'integer', 'min:1', 'max:365'],
            'prescriptions.*.jumlah' => ['required', 'integer', 'min:1'],
            'prescriptions.*.rute_pemberian' => ['nullable', 'string', 'max:50'],
            'prescriptions.*.aturan_pakai' => ['required', 'string', 'max:150'],
            'prescriptions.*.catatan' => ['nullable', 'string', 'max:255'],
            'prescriptions.*.harga' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
