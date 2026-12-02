<?php

namespace App\Http\Requests\Master\Pegawai;

use App\Models\Master\Pegawai;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['is_active', 'remove_foto'] as $booleanField) {
            if ($this->has($booleanField)) {
                $normalized = filter_var($this->input($booleanField), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($normalized !== null) {
                    $merge[$booleanField] = $normalized;
                }
            }
        }

        foreach (['profesi_ids', 'jabatan_ids', 'unit_kerja_ids'] as $arrayField) {
            if ($this->has($arrayField)) {
                $raw = $this->input($arrayField);
                if ($raw === null || $raw === '') {
                    $merge[$arrayField] = [];
                } elseif (is_array($raw)) {
                    $merge[$arrayField] = array_values(array_filter($raw, fn ($value) => $value !== null && $value !== ''));
                }
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $pegawai = $this->route('pegawai');
        $pegawaiId = $pegawai instanceof Pegawai ? $pegawai->id : $pegawai;

        return [
            'nip' => ['nullable', 'string', 'max:50', Rule::unique('pegawais', 'nip')->ignore($pegawaiId)],
            'nik' => ['nullable', 'string', 'max:20', Rule::unique('pegawais', 'nik')->ignore($pegawaiId)],
            'nama' => ['required', 'string', 'max:255'],
            'gelar_depan' => ['nullable', 'string', 'max:50'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'agama' => ['nullable', 'string', 'max:50'],
            'status_pernikahan' => ['nullable', 'string', 'max:50'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_foto' => ['sometimes', 'boolean'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'rt' => ['nullable', 'string', 'max:5'],
            'rw' => ['nullable', 'string', 'max:5'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'status_kepegawaian_id' => ['nullable', 'integer', 'exists:master_status_kepegawaians,id'],
            'pendidikan_id' => ['nullable', 'integer', 'exists:master_pendidikans,id'],
            'tanggal_masuk' => ['nullable', 'date'],
            'tanggal_keluar' => ['nullable', 'date', 'after_or_equal:tanggal_masuk'],
            'is_active' => ['sometimes', 'boolean'],
            'profesi_ids' => ['nullable', 'array'],
            'profesi_ids.*' => ['integer', 'distinct', 'exists:master_profesis,id'],
            'jabatan_ids' => ['nullable', 'array'],
            'jabatan_ids.*' => ['integer', 'distinct', 'exists:master_jabatans,id'],
            'unit_kerja_ids' => ['nullable', 'array'],
            'unit_kerja_ids.*' => ['integer', 'distinct', 'exists:master_unit_kerjas,id'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama pegawai wajib diisi.',
            'nip.unique' => 'NIP sudah terdaftar pada pegawai lain.',
            'nik.unique' => 'NIK sudah terdaftar pada pegawai lain.',
            'jenis_kelamin.in' => 'Jenis kelamin harus L atau P.',
            'email.email' => 'Format email tidak valid.',
            'foto.image' => 'File foto harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat jpg, jpeg, png, atau webp.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'tanggal_keluar.after_or_equal' => 'Tanggal keluar tidak boleh lebih awal dari tanggal masuk.',
            'profesi_ids.*.distinct' => 'Profesi tidak boleh duplikat.',
            'jabatan_ids.*.distinct' => 'Jabatan tidak boleh duplikat.',
            'unit_kerja_ids.*.distinct' => 'Unit kerja tidak boleh duplikat.',
        ];
    }
}
