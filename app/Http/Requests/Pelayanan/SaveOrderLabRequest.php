<?php

namespace App\Http\Requests\Pelayanan;

use Illuminate\Foundation\Http\FormRequest;

class SaveOrderLabRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['nullable', 'integer'],
            'jenis' => ['required', 'in:lab,radiologi'],
            'nama_pemeriksaan' => ['required', 'string', 'max:150'],
            'kode_loinc' => ['nullable', 'string', 'max:40'],
            'prioritas' => ['nullable', 'in:routine,urgent,stat'],
            'catatan_klinis' => ['nullable', 'string'],
            'status' => ['nullable', 'in:ordered,in_progress,completed,cancelled'],
            'hasil' => ['nullable', 'string'],
            'nilai_rujukan' => ['nullable', 'string', 'max:150'],
            'satuan_hasil' => ['nullable', 'string', 'max:50'],
        ];
    }
}
