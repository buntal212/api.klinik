<?php

namespace App\Http\Requests\Pelayanan;

use Illuminate\Foundation\Http\FormRequest;

class SaveTindakLanjutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'edukasi' => ['nullable', 'string'],
            'status_pulang' => ['nullable', 'in:berobat_jalan,kontrol_ulang,rujuk_vertikal,rujuk_internal,rawat_inap,meninggal,aps'],
            'kd_status_pulang_bpjs' => ['nullable', 'string', 'max:20'],
            'tgl_kontrol_ulang' => ['nullable', 'date'],
            'faskes_rujukan' => ['nullable', 'string', 'max:150'],
            'poli_rujukan' => ['nullable', 'string', 'max:100'],
            'catatan_tindak_lanjut' => ['nullable', 'string'],
            'no_sep' => ['nullable', 'string', 'max:40'],
            'no_kunjungan_pcare' => ['nullable', 'string', 'max:40'],
        ];
    }
}
